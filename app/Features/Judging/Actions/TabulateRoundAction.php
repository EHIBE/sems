<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\Actions\Engines\TabulateRankSum;
use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\DTOs\TabulatedEntry;
use App\Features\Judging\DTOs\TabulationData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Exceptions\TabulationBlockedException;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Policies\JudgingAccess;
use App\Features\Judging\Support\JudgingAuthorizer;
use App\Features\Judging\Support\LoadedTabulation;
use App\Features\Judging\Support\RoundProgress;
use App\Features\Judging\Support\SetupReader;
use App\Features\Judging\Support\TabulationInputs;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Support\RoundScope;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\DTOs\NewResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Support\Clock;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(JudgingAccess::TABULATE_ABILITY)]
final readonly class TabulateRoundAction
{
    public function __construct(
        private JudgingAuthorizer $authorizer,
        private RoundCatalog $rounds,
        private EventCatalog $events,
        private SetupReader $setups,
        private RoundProgress $progress,
        private RoundScope $scopes,
        private TabulationInputs $inputs,
        private TabulateAverage $average,
        private TabulateRankSum $rankSum,
        private SubmitResultAction $submit,
        private Dispatcher $dispatcher,
        private Clock $clock,
        private ConnectionInterface $database,
    ) {}

    public function execute(ActorData $actor, int $roundId): TabulationData
    {
        $round = $this->rounds->find($roundId) ?? throw NotFoundException::for('round');
        $event = $this->events->find($round->eventId) ?? throw NotFoundException::for('event');

        $this->authorizer->authorize($actor, 'tabulate', JudgingAccess::TABULATE_ABILITY, AuditSubject::Round, $round->id, $event->editionId);

        /** @var TabulationData|TabulationBlockedException $outcome */
        $outcome = $this->database->transaction(fn (): TabulationData|TabulationBlockedException => $this->tabulate($actor, $event, $round));

        if ($outcome instanceof TabulationBlockedException) {
            throw $outcome;
        }

        return $outcome;
    }

    private function tabulate(ActorData $actor, EventData $event, RoundData $round): TabulationData|TabulationBlockedException
    {
        $setup = $this->setups->lockedModel($event->id)->toData();
        $snapshot = $this->progress->snapshot($setup->id, $round->id);

        if (! $snapshot->isComplete()) {
            throw InvalidJudgingActionException::notComplete();
        }

        $refusal = $this->refusal($setup);

        if ($refusal instanceof TabulationBlockedException) {
            return $this->blocked($event, $round, $refusal);
        }

        $entryIds = array_values(array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id)));
        $loaded = $this->inputs->load($setup, $setup->method, $round->id, $entryIds, $snapshot);
        $isFinalRanking = $this->scopes->resultRoundId($event, $round) === null;
        $existing = Tabulation::query()->where('round_id', $round->id)->where('inputs_hash', $loaded->inputsHash)->first();

        if ($existing instanceof Tabulation) {
            return new TabulationData($existing->id, $existing->result_version_id, $isFinalRanking, true);
        }

        return $this->store($actor, $event, $round, $setup, $loaded, $isFinalRanking);
    }

    private function refusal(JudgingSetupData $setup): ?TabulationBlockedException
    {
        if (! $setup->method->isImplemented()) {
            return $setup->method === JudgeMethod::Unset
                ? TabulationBlockedException::methodUnset()
                : TabulationBlockedException::methodNotImplemented($setup->method->value);
        }

        return $setup->isReadyForScoring() ? null : TabulationBlockedException::setupIncomplete();
    }

    private function store(
        ActorData $actor,
        EventData $event,
        RoundData $round,
        JudgingSetupData $setup,
        LoadedTabulation $loaded,
        bool $isFinalRanking,
    ): TabulationData|TabulationBlockedException {
        try {
            $result = $setup->method === JudgeMethod::RankSum ? $this->rankSum->execute($loaded->input) : $this->average->execute($loaded->input);
            $version = $this->submit->execute($actor, $this->newResult($event, $round, $result->entries, $result->judgeCount, $isFinalRanking, $setup->method));
        } catch (ProblemException $problemException) {
            return $this->blocked($event, $round, TabulationBlockedException::resultRefused($problemException->problemDetail()));
        }

        $tabulation = new Tabulation;
        $tabulation->fill([
            'round_id' => $round->id,
            'method' => $setup->method,
            'inputs_hash' => $loaded->inputsHash,
            'output' => $result->toArray(),
            'result_version_id' => $version->id,
        ]);
        $tabulation->created_at = $this->clock->now();
        $tabulation->save();

        $this->dispatcher->dispatch(new RoundTabulated($event->editionId, $event->id, $round->id, $tabulation->id, $version->id, $isFinalRanking));

        return new TabulationData($tabulation->id, $version->id, $isFinalRanking, false);
    }

    /**
     * @param  list<TabulatedEntry>  $entries
     */
    private function newResult(EventData $event, RoundData $round, array $entries, int $judgeCount, bool $isFinalRanking, JudgeMethod $method): NewResultData
    {
        return new NewResultData(
            eventId: $event->id,
            roundId: $isFinalRanking ? null : $round->id,
            clientUuid: null,
            clientCreatedAt: null,
            entries: array_map(
                static fn (TabulatedEntry $entry): ResultEntryData => new ResultEntryData($entry->entryId, EntryStatus::Competing, $entry->rank, $entry->totalThousandths),
                $entries,
            ),
            remarks: "Tabulated from {$judgeCount} judges by the ".mb_strtolower($method->getLabel()).' method.',
            photosExpected: 0,
        );
    }

    private function blocked(EventData $event, RoundData $round, TabulationBlockedException $exception): TabulationBlockedException
    {
        $this->dispatcher->dispatch(new TabulationBlocked($event->editionId, $event->id, $round->id, $exception->reason));

        return $exception;
    }
}
