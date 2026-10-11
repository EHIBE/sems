<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\DTOs\VolunteerData;
use App\Features\Events\DTOs\AssignedVolunteerData;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.assignments.save')]
final readonly class AssignVolunteersAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AuditRecorder $audit,
        private VolunteerList $volunteers,
        private Clock $clock,
    ) {}

    /**
     * @return array<int, AssignedVolunteerData>
     */
    public function execute(ActorData $actor, AssignVolunteersData $input): array
    {
        $this->authorizer->authorize(
            $actor,
            'update',
            VolunteerAssignment::class,
            AuditSubject::Event,
            'events.assignments.save',
            $input->eventId,
        );

        $desired = $this->desiredPrimaryFlags($input->volunteers);
        $known = $this->volunteers->byIds(array_keys($desired));

        foreach (array_keys($desired) as $userId) {
            if (! isset($known[$userId])) {
                throw EventValidationException::field('volunteers', 'A selected volunteer does not exist.');
            }
        }

        return $this->database->transaction(fn (): array => $this->sync($actor, $input->eventId, $desired, $known));
    }

    /**
     * @param  array<int, VolunteerInputData>  $volunteers
     * @return array<int, bool>
     */
    private function desiredPrimaryFlags(array $volunteers): array
    {
        $flags = [];

        foreach ($volunteers as $volunteer) {
            if (isset($flags[$volunteer->userId])) {
                throw EventValidationException::field('volunteers', 'A volunteer can be assigned to an event only once.');
            }

            $flags[$volunteer->userId] = $volunteer->isPrimary;
        }

        if (count(array_filter($flags)) > 1) {
            throw EventValidationException::field('volunteers', 'Only one volunteer can be the primary volunteer of an event.');
        }

        return $flags;
    }

    /**
     * @param  array<int, bool>  $desired
     * @param  array<int, VolunteerData>  $known
     * @return array<int, AssignedVolunteerData>
     */
    private function sync(ActorData $actor, int $eventId, array $desired, array $known): array
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        $existing = [];
        $ids = [];

        $stored = VolunteerAssignment::query()
            ->where('event_id', $event->id)
            ->get(['id', 'event_id', 'user_id', 'is_primary']);

        foreach ($stored as $assignment) {
            $existing[$assignment->user_id] = $assignment->is_primary;
            $ids[$assignment->user_id] = $assignment->id;
        }

        $added = array_diff_key($desired, $existing);

        foreach (array_keys($added) as $userId) {
            if (! $known[$userId]->active) {
                throw EventValidationException::field('volunteers', 'A deactivated volunteer cannot be assigned to an event.');
            }
        }

        $removed = [];
        $demoted = [];
        $promoted = [];

        foreach ($existing as $userId => $isPrimary) {
            if (! isset($desired[$userId])) {
                $removed[] = $ids[$userId];
            } elseif ($isPrimary && ! $desired[$userId]) {
                $demoted[] = $ids[$userId];
            } elseif (! $isPrimary && $desired[$userId]) {
                $promoted[] = $ids[$userId];
            }
        }

        if ($removed === [] && $demoted === [] && $promoted === [] && $added === []) {
            return $this->describeAll($desired, $known);
        }

        $before = $this->format($existing);

        $this->remove($removed);
        $this->setPrimary($demoted, false);
        $this->setPrimary($promoted, true);
        $this->insert($event->id, $added);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::EventUpdated,
            actor: $actor,
            subject: AuditSubject::Event,
            subjectId: $event->id,
            editionId: $event->edition_id,
            before: ['volunteers' => $before],
            after: ['volunteers' => $this->format($desired)],
        ));

        return $this->describeAll($desired, $known);
    }

    /**
     * @param  array<int, bool>  $added
     */
    private function insert(int $eventId, array $added): void
    {
        if ($added === []) {
            return;
        }

        $now = $this->clock->now();
        $rows = [];

        foreach ($added as $userId => $isPrimary) {
            $rows[] = [
                'event_id' => $eventId,
                'user_id' => $userId,
                'is_primary' => $isPrimary,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        VolunteerAssignment::query()->insert($rows);
    }

    /**
     * @param  array<int, int>  $assignmentIds
     */
    private function remove(array $assignmentIds): void
    {
        if ($assignmentIds === []) {
            return;
        }

        VolunteerAssignment::query()->whereIn('id', $assignmentIds)->delete();
    }

    /**
     * @param  array<int, int>  $assignmentIds
     */
    private function setPrimary(array $assignmentIds, bool $isPrimary): void
    {
        if ($assignmentIds === []) {
            return;
        }

        VolunteerAssignment::query()->whereIn('id', $assignmentIds)->update(['is_primary' => $isPrimary]);
    }

    /**
     * @param  array<int, bool>  $flags
     * @return array<int, array{user_id: int, is_primary: bool}>
     */
    private function format(array $flags): array
    {
        ksort($flags);

        $rows = [];

        foreach ($flags as $userId => $isPrimary) {
            $rows[] = ['user_id' => $userId, 'is_primary' => $isPrimary];
        }

        return $rows;
    }

    /**
     * @param  array<int, bool>  $desired
     * @param  array<int, VolunteerData>  $known
     * @return array<int, AssignedVolunteerData>
     */
    private function describeAll(array $desired, array $known): array
    {
        $assigned = [];

        foreach ($desired as $userId => $isPrimary) {
            $assigned[] = new AssignedVolunteerData($userId, $known[$userId]->name, $known[$userId]->username, $isPrimary);
        }

        usort($assigned, static fn (AssignedVolunteerData $left, AssignedVolunteerData $right): int => [$left->name, $left->userId] <=> [$right->name, $right->userId]);

        return $assigned;
    }
}
