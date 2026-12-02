<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\BracketPlanner;
use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\PlannedSideData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\BracketDraft;
use App\Features\Scoring\Support\BracketPlanners;
use App\Features\Scoring\Support\CurrentEditionGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(RoundAccess::MANAGE_ABILITY)]
final readonly class GenerateBracketAction
{
    public function __construct(
        private RoundAccess $access,
        private CurrentEditionGuard $currentEdition,
        private EventCatalog $events,
        private EventResultGuard $results,
        private BracketPlanners $planners,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
    ) {}

    /**
     * @return list<RoundData> The generated rounds in play order, or none when a Final ranking only event drops its bracket
     */
    public function execute(ActorData $actor, GenerateBracketData $input): array
    {
        $this->access->authorizeManagement($actor, null);

        $event = $this->currentEdition->currentEvent($input->eventId);
        $planner = $this->planner($event);
        $plan = $planner instanceof BracketPlanner ? $planner->execute(new BracketPlanInput($this->seeding($event, $input), $input->withThirdPlace, $event->match->hasGrandFinalReset)) : new BracketPlanData([]);

        try {
            return $this->database->transaction(fn (): array => $this->replace($actor, $event, $input, $plan));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw InvalidBracketException::rebuiltMeanwhile($event->name, $uniqueConstraintViolationException);
        } catch (QueryException $queryException) {
            throw RecordInUseException::isCausedBy($queryException) ? RecordInUseException::for('round', $queryException) : $queryException;
        }
    }

    private function planner(EventData $event): ?BracketPlanner
    {
        if ($event->isJudged) {
            throw InvalidBracketException::judgedEvent($event->name);
        }

        return $this->planners->for($event->competitionFormat);
    }

    /**
     * @return list<int>
     */
    private function seeding(EventData $event, GenerateBracketData $input): array
    {
        BracketDraft::assertSeeding($input->seeding);

        $entryIds = array_map(static fn (EntryData $entry): int => $entry->id, $this->events->entries($event->id));
        $seeded = $input->seeding;
        sort($entryIds);
        sort($seeded);

        if ($seeded !== $entryIds) {
            throw InvalidBracketException::seedingNotEntries();
        }

        return $input->seeding;
    }

    /**
     * @return list<RoundData>
     */
    private function replace(ActorData $actor, EventData $event, GenerateBracketData $input, BracketPlanData $plan): array
    {
        $existing = Round::query()->where('event_id', $event->id)->lockForUpdate()->with('sides')->orderBy('sequence')->get();

        if ($this->results->hasResults($event->id)) {
            throw InvalidBracketException::hasResults($event->name);
        }

        $generated = $existing->filter(static fn (Round $round): bool => $round->bracket !== null);

        if ($plan->matches === [] && $generated->isEmpty()) {
            throw InvalidBracketException::notGenerated($event->name);
        }

        $before = array_values($generated->map(static fn (Round $round): array => ['id' => $round->id, 'name' => $round->name, 'sides' => $round->sideChoices()])->all());

        RoundSide::query()->whereIn('round_id', $generated->modelKeys())->delete();
        Round::query()->whereKey($generated->modelKeys())->delete();

        $offset = $this->lastHandMadeSequence($existing->all());

        if ($offset + count($plan->matches) > InvalidRoundException::SEQUENCE_MAX) {
            throw InvalidBracketException::tooManyRounds($event->name);
        }

        $rounds = $this->write($event, $plan, $offset);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::BracketGenerated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->editionId,
            before: $before === [] ? null : ['rounds' => $before],
            after: [
                'competition_format' => $event->competitionFormat->value,
                'seeding' => $plan->matches === [] ? [] : $input->seeding,
                'third_place' => $input->withThirdPlace,
                'grand_final_reset' => $event->match->hasGrandFinalReset,
                'rounds' => array_map(static fn (Round $round): array => ['id' => $round->id, 'name' => $round->name, 'sides' => $round->sideChoices()], $rounds),
            ],
        ));

        return array_map(static fn (Round $round): RoundData => $round->toData(), $rounds);
    }

    /**
     * @param  array<int, Round>  $rounds
     */
    private function lastHandMadeSequence(array $rounds): int
    {
        $last = 0;

        foreach ($rounds as $round) {
            if ($round->bracket === null) {
                $last = max($last, $round->sequence);
            }
        }

        return $last;
    }

    /**
     * @return list<Round>
     */
    private function write(EventData $event, BracketPlanData $plan, int $offset): array
    {
        $rounds = [];
        $ids = [];

        foreach ($plan->matches as $match) {
            $round = Round::query()->create([
                'event_id' => $event->id,
                'name' => $match->name,
                'sequence' => $offset + $match->key,
                'kind' => RoundKind::Informational,
                'format' => RoundFormat::Match,
                'bracket' => $match->bracket,
                'bracket_round' => $match->bracketRound,
                'bracket_position' => $match->bracketPosition,
                'is_conditional' => $match->isConditional,
            ]);
            $ids[$match->key] = $round->id;

            foreach ([1 => $match->first, 2 => $match->second] as $side => $planned) {
                $this->writeSide($round->id, $side, $planned, $ids);
            }

            $rounds[] = $round->load('sides');
        }

        return $rounds;
    }

    /**
     * @param  array<int, int>  $ids
     */
    private function writeSide(int $roundId, int $side, PlannedSideData $planned, array $ids): void
    {
        if ($planned->leagueRank !== null) {
            return;
        }

        RoundSide::query()->create([
            'round_id' => $roundId,
            'side' => $side,
            'event_entry_id' => $planned->entryId,
            'source_round_id' => $planned->sourceKey === null ? null : $ids[$planned->sourceKey],
            'source_outcome' => $planned->sourceOutcome,
        ]);
    }
}
