<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Policies\RoundAccess;
use App\Features\Scoring\Support\CurrentEditionGuard;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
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
    ) {}

    public function execute(ActorData $actor, SaveRoundData $input): RoundData
    {
        $this->access->authorizeManagement($actor, $input->id);

        $event = $this->currentEdition->currentEvent($input->eventId);

        $this->guardFields($input);
        $this->guardEntryOrder($input);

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

    private function save(ActorData $actor, SaveRoundData $input, EventData $event): RoundData
    {
        $round = $this->load($input);
        $isNew = ! $round->exists;
        $before = $isNew ? [] : $round->auditValues();

        $round->fill([
            'event_id' => $input->eventId,
            'name' => $input->name,
            'sequence' => $input->sequence,
            'kind' => $input->kind,
            'entry_order' => $input->entryOrder === [] ? null : $input->entryOrder,
        ]);

        $after = $round->auditValues();

        if (! $isNew && $before === $after) {
            return $round->toData();
        }

        if (! $isNew && $round->isDirty('kind') && $this->results->hasResults($round->event_id)) {
            throw InvalidRoundException::kindLocked($round->id);
        }

        $round->save();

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

        return $round->toData();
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
