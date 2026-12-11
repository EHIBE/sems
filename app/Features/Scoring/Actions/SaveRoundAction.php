<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Support\SessionRules;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Contracts\RoundResults;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidBracketException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\CurrentEditionGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;

#[RequiresAbility(RoundAccess::MANAGE_ABILITY)]
final readonly class SaveRoundAction
{
    public function __construct(
        private RoundAccess $access,
        private CurrentEditionGuard $currentEdition,
        private EventCatalog $events,
        private EventResultGuard $results,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private RoundCatalog $rounds,
        private RoundResults $roundResults,
        private SessionRules $schedule,
    ) {}

    public function execute(ActorData $actor, SaveRoundData $input): RoundData
    {
        $this->access->authorizeManagement($actor, $input->id);

        $event = $this->currentEdition->currentEvent($input->eventId);

        if ($event->isPageant) {
            throw InvalidRoundException::pageantHasNoRounds();
        }

        $this->guardFields($input);
        $this->guardEntryOrder($input);
        $this->guardSchedule($input);
        $this->guardSides($input);

        try {
            return $this->database->transaction(fn (): RoundData => $this->save($actor, $input, $event));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw InvalidRoundException::sequenceTaken($input->sequence, $uniqueConstraintViolationException);
        }
    }

    private function guardFields(SaveRoundData $input): void
    {
        if ($input->name === '') {
            throw InvalidRoundException::nameRequired();
        }

        if (mb_strlen($input->name) > InvalidRoundException::NAME_MAX_LENGTH) {
            throw InvalidRoundException::nameTooLong();
        }

        if ($input->sequence < 1 || $input->sequence > InvalidRoundException::SEQUENCE_MAX) {
            throw InvalidRoundException::sequenceOutOfRange($input->sequence);
        }

        if ($input->weight !== null && ($input->weight < 1 || $input->weight > InvalidRoundException::WEIGHT_MAX)) {
            throw InvalidRoundException::weightOutOfRange($input->weight);
        }
    }

    private function guardEntryOrder(SaveRoundData $input): void
    {
        if ($input->entryOrder === []) {
            return;
        }

        $belonging = [];

        foreach ($this->events->entries($input->eventId) as $entry) {
            $belonging[$entry->id] = true;
        }

        $seen = [];

        foreach ($input->entryOrder as $entryId) {
            if (isset($seen[$entryId])) {
                throw InvalidRoundException::duplicateEntry($entryId);
            }

            if (! isset($belonging[$entryId])) {
                throw InvalidRoundException::foreignEntry($entryId, $input->eventId);
            }

            $seen[$entryId] = true;
        }
    }

    private function guardSchedule(SaveRoundData $input): void
    {
        if (! $input->startsAt instanceof CarbonImmutable) {
            if ($input->endsAt instanceof CarbonImmutable) {
                throw InvalidRoundException::endWithoutStart();
            }

            return;
        }

        $this->schedule->assertSchedule($input->venueId, $input->startsAt, $input->endsAt);

        if ($input->venueId === null) {
            return;
        }

        foreach ($this->rounds->forEvent($input->eventId) as $other) {
            if ($other->id !== $input->id && $other->venueId === $input->venueId && $this->overlaps($input, $other)) {
                throw InvalidRoundException::overlaps($other->id);
            }
        }
    }

    private function overlaps(SaveRoundData $input, RoundData $other): bool
    {
        if (! $input->startsAt instanceof CarbonImmutable || ! $other->startsAt instanceof CarbonImmutable) {
            return false;
        }

        if ($other->startsAt->equalTo($input->startsAt)) {
            return true;
        }

        return $other->startsAt->lessThan($input->endsAt ?? $input->startsAt)
            && $input->startsAt->lessThan($other->endsAt ?? $other->startsAt);
    }

    private function guardSides(SaveRoundData $input): void
    {
        $eventRounds = [];

        foreach ($this->rounds->forEvent($input->eventId) as $round) {
            $eventRounds[$round->id] = $round;
            $this->guardDependent($input, $round);
        }

        if ($input->format === RoundFormat::Ranked) {
            if ($input->sides !== []) {
                throw InvalidRoundException::sidesOnlyForMatch();
            }

            return;
        }

        if ($input->kind === RoundKind::Judged) {
            throw InvalidRoundException::judgedRoundIsRanked();
        }

        if ($input->sides === [] && $input->id !== null && ($eventRounds[$input->id] ?? null)?->bracket === BracketSide::Final) {
            return;
        }

        if (count($input->sides) !== count(RoundSideData::SIDES)) {
            throw InvalidRoundException::matchNeedsTwoSides();
        }

        $belonging = [];

        foreach ($this->events->entries($input->eventId) as $entry) {
            $belonging[$entry->id] = true;
        }

        foreach ($input->sides as $side) {
            $this->guardSide($input, $side, $belonging, $eventRounds);
        }

        if ($input->sides[0]->choice() === $input->sides[1]->choice()) {
            throw InvalidRoundException::sameSideTwice(RoundSideData::SECOND);
        }
    }

    private function guardDependent(SaveRoundData $input, RoundData $round): void
    {
        foreach ($round->sides as $side) {
            if ($input->id !== null && $side->sourceRoundId === $input->id && $round->sequence <= $input->sequence) {
                throw InvalidRoundException::dependentNotLater($round->id);
            }
        }
    }

    /**
     * @param  array<int, true>  $belonging
     * @param  array<int, RoundData>  $eventRounds
     */
    private function guardSide(SaveRoundData $input, RoundSideData $side, array $belonging, array $eventRounds): void
    {
        if ($side->sourceRoundId === null) {
            if (! isset($belonging[$side->eventEntryId ?? 0])) {
                throw InvalidRoundException::foreignSideEntry($side->side, $side->eventEntryId ?? 0);
            }

            return;
        }

        $source = $eventRounds[$side->sourceRoundId] ?? null;

        if (! $source instanceof RoundData || $source->id === $input->id || $source->sequence >= $input->sequence) {
            throw InvalidRoundException::sourceNotEarlier($side->side, $side->sourceRoundId);
        }
    }

    private function save(ActorData $actor, SaveRoundData $input, EventData $event): RoundData
    {
        $round = $this->load($input);
        $isNew = ! $round->exists;

        if ($round->is_tiebreaker) {
            throw InvalidRoundException::tiebreakerLocked($round->id);
        }

        $before = $isNew ? [] : [...$round->auditValues(), 'sides' => $round->sideChoices()];

        $round->fill([
            'event_id' => $input->eventId,
            'name' => $input->name,
            'sequence' => $input->sequence,
            'kind' => $input->kind,
            'entry_order' => $input->entryOrder === [] ? null : $input->entryOrder,
            'format' => $input->format,
            'weight' => $input->weight,
            'venue_id' => $input->startsAt instanceof CarbonImmutable ? $input->venueId : null,
            'starts_at' => $input->startsAt?->utc(),
            'ends_at' => $input->endsAt?->utc(),
            'day_number' => $input->startsAt instanceof CarbonImmutable ? $this->schedule->normalizedDayNumber($input->dayNumber) : null,
        ]);

        $sides = array_map(static fn (RoundSideData $side): string => $side->choice(), $input->sides);
        $after = [...$round->auditValues(), 'sides' => $sides];

        if (! $isNew && $before === $after) {
            return $round->toData();
        }

        if (! $isNew && $round->isDirty('kind') && $this->results->hasResults($round->event_id)) {
            throw InvalidRoundException::kindLocked($round->id);
        }

        $sidesChanged = $isNew || $before['sides'] !== $sides;

        if (! $isNew && $round->bracket !== null && ($sidesChanged || $round->isDirty('format'))) {
            throw InvalidBracketException::structureLocked($round->id);
        }

        $this->guardResultLocks($round, $isNew, $sidesChanged);

        $round->save();

        if ($sidesChanged) {
            $this->syncSides($round, $input->sides);
        }

        $changed = $isNew ? array_keys($after) : $this->changedKeys($before, $after);
        /** @var array<string, mixed> $changedBefore */
        $changedBefore = Arr::only($before, $changed);
        /** @var array<string, mixed> $changedAfter */
        $changedAfter = Arr::only($after, $changed);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::RoundUpdated,
            actor: $actor,
            subject: AuditSubject::Round,
            subjectId: $round->id,
            editionId: $event->editionId,
            before: $isNew ? null : $changedBefore,
            after: $changedAfter,
        ));

        return $round->load('sides')->toData();
    }

    private function guardResultLocks(Round $round, bool $isNew, bool $sidesChanged): void
    {
        if ($isNew || (! $round->isDirty('format') && ! $sidesChanged)) {
            return;
        }

        if ($this->roundResults->withResults([$round->id]) === []) {
            return;
        }

        throw $round->isDirty('format') ? InvalidRoundException::formatLocked($round->id) : InvalidRoundException::sidesLocked($round->id);
    }

    /**
     * @param  list<RoundSideData>  $sides
     */
    private function syncSides(Round $round, array $sides): void
    {
        RoundSide::query()->where('round_id', $round->id)->delete();

        foreach ($sides as $side) {
            RoundSide::query()->create([
                'round_id' => $round->id,
                'side' => $side->side,
                'event_entry_id' => $side->eventEntryId,
                'source_round_id' => $side->sourceRoundId,
                'source_outcome' => $side->sourceOutcome,
            ]);
        }
    }

    private function load(SaveRoundData $input): Round
    {
        if ($input->id === null) {
            return new Round;
        }

        $round = Round::query()->lockForUpdate()->findOrFail($input->id);

        if ($round->event_id !== $input->eventId) {
            throw InvalidRoundException::eventCannotChange();
        }

        return $round;
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return list<string>
     */
    private function changedKeys(array $before, array $after): array
    {
        $changed = [];

        foreach ($after as $key => $value) {
            if ($before[$key] !== $value) {
                $changed[] = $key;
            }
        }

        return $changed;
    }
}
