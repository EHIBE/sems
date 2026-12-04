<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\Actions\Engines\TabulateAverage;
use App\Features\Judging\Actions\Engines\TabulateRankSum;
use App\Features\Judging\Actions\Engines\TabulateTrimmedMean;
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
use App\Features\Judging\Support\RoundCombiner;
use App\Features\Judging\Support\RoundEntries;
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
        private RoundEntries $roundEntries,
        private JudgingAuthorizer $authorizer,
        private RoundCatalog $rounds,
        private EventCatalog $events,
        private SetupReader $setups,
        private RoundProgress $progress,
        private RoundScope $scopes,
        private RoundCombiner $combiner,
        private TabulationInputs $inputs,
        private TabulateAverage $average,
        private TabulateRankSum $rankSum,
        private TabulateTrimmedMean $trimmedMean,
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

        $entryIds = $this->roundEntries->idsOf($round);
        $loaded = $this->inputs->load($setup, $setup->method, $round->id, $entryIds, $snapshot);
        $isFinalRanking = $this->scopes->resultRoundId($event, $round) === null;
        $combined = $this->scopes->combinedRounds($event, $round);

        try {
            $earlier = $combined === [] ? [] : $this->combiner->earlier($combined, $round->id);
        } catch (TabulationBlockedException $tabulationBlockedException) {
            return $this->blocked($event, $round, $tabulationBlockedException);
        }

        $inputsHash = $combined === [] ? $loaded->inputsHash : $this->combiner->hash($loaded->inputsHash, $earlier);
        $existing = Tabulation::query()->where('round_id', $round->id)->where('inputs_hash', $inputsHash)->first();

        if ($existing instanceof Tabulation) {
            return new TabulationData($existing->id, $existing->result_version_id, $isFinalRanking, true);
        }

        return $this->store($actor, $event, $round, $setup, $loaded, $isFinalRanking, $combined, $earlier, $inputsHash);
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

    /**
     * @param  list<RoundData>  $combined
     * @param  array<int, Tabulation>  $earlier
     */
    private function store(
        ActorData $actor,
        EventData $event,
        RoundData $round,
        JudgingSetupData $setup,
        LoadedTabulation $loaded,
        bool $isFinalRanking,
        array $combined,
        array $earlier,
        string $inputsHash,
    ): TabulationData|TabulationBlockedException {
        try {
            $result = match ($setup->method) {
                JudgeMethod::RankSum => $this->rankSum->execute($loaded->input),
                JudgeMethod::TrimmedMean => $this->trimmedMean->execute($loaded->input),
                default => $this->average->execute($loaded->input),
            };
            $version = $this->submit->execute($actor, $combined === []
                ? $this->newResult($event, $round, $result->entries, $this->remarks($result->judgeCount, $setup->method), $isFinalRanking)
                : $this->newResult($event, $round, $this->combiner->combine($event->roundRule, $loaded->input->entryIds, $combined, $earlier, $round->id, $result), $this->combinedRemarks($event->roundRule, count($combined)), $isFinalRanking));
        } catch (ProblemException $problemException) {
            return $this->blocked($event, $round, TabulationBlockedException::resultRefused($problemException->problemDetail()));
        }

        $tabulation = new Tabulation;
        $tabulation->fill([
            'round_id' => $round->id,
            'method' => $setup->method,
            'inputs_hash' => $inputsHash,
            'output' => $result->toArray(),
            'result_version_id' => $version->id,
        ]);
        $tabulation->created_at = $this->clock->now();
        $tabulation->save();

        $this->dispatcher->dispatch(new RoundTabulated($event->editionId, $event->id, $round->id, $tabulation->id, $version->id, $isFinalRanking));

        return new TabulationData($tabulation->id, $version->id, $isFinalRanking, false);
    }

    private function remarks(int $judgeCount, JudgeMethod $method): string
    {
        return "Tabulated from {$judgeCount} judges by the ".mb_strtolower($method->getLabel()).' method.';
    }

    private function combinedRemarks(RoundRule $rule, int $roundCount): string
    {
        return "Combined from {$roundCount} judged rounds by the ".mb_strtolower($rule->getLabel()).' rule.';
    }

    /**
     * @param  list<TabulatedEntry>  $entries
     */
    private function newResult(EventData $event, RoundData $round, array $entries, string $remarks, bool $isFinalRanking): NewResultData
    {
        return new NewResultData(
            eventId: $event->id,
            roundId: $isFinalRanking ? null : $round->id,
            clientUuid: null,
            clientCreatedAt: null,
            entries: [
                ...array_map(
                    static fn (TabulatedEntry $entry): ResultEntryData => new ResultEntryData($entry->entryId, EntryStatus::Competing, $entry->rank, $entry->totalThousandths),
                    $entries,
                ),
                ...($round->isTiebreaker ? [] : $this->cutEntries($event, $entries)),
            ],
            remarks: $remarks,
            photosExpected: 0,
        );
    }

    /**
     * @param  list<TabulatedEntry>  $entries
     * @return list<ResultEntryData> The entries a pageant cut left out of this segment, listed without a place
     */
    private function cutEntries(EventData $event, array $entries): array
    {
        $scored = array_map(static fn (TabulatedEntry $entry): int => $entry->entryId, $entries);
        $absent = [];

        foreach ($this->events->entries($event->id) as $entry) {
            if (! in_array($entry->id, $scored, true)) {
                $absent[] = new ResultEntryData($entry->id, EntryStatus::NoShow, null, null);
            }
        }

        return $absent;
    }

    private function blocked(EventData $event, RoundData $round, TabulationBlockedException $exception): TabulationBlockedException
    {
        $this->dispatcher->dispatch(new TabulationBlocked($event->editionId, $event->id, $round->id, $exception->reason));

        return $exception;
    }
}
