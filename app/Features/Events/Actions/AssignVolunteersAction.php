<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Accounts\Contracts\VolunteerList;
use App\Features\Accounts\DTOs\VolunteerData;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\AssignedVolunteerData;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Events\VolunteerAssignmentChanged;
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
use Illuminate\Contracts\Events\Dispatcher;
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
        private RoundSchedule $rounds,
        private Dispatcher $dispatcher,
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

        $desired = $this->desired($input);
        $userIds = array_values(array_unique(array_map(static fn (VolunteerInputData $volunteer): int => $volunteer->userId, $desired)));
        $known = $this->volunteers->byIds($userIds);

        foreach ($userIds as $userId) {
            if (! isset($known[$userId])) {
                throw EventValidationException::field('volunteers', 'A selected volunteer does not exist.');
            }
        }

        return $this->database->transaction(fn (): array => $this->sync($actor, $input->eventId, $desired, $known));
    }

    /**
     * @return array<string, VolunteerInputData> The desired assignments keyed by scope and user
     */
    private function desired(AssignVolunteersData $input): array
    {
        $roundIds = [];

        foreach ($this->rounds->forEvents([$input->eventId])[$input->eventId] ?? [] as $round) {
            $roundIds[$round->id] = true;
        }

        $desired = [];
        $primaries = [];

        foreach ($input->volunteers as $volunteer) {
            if ($volunteer->roundId !== null && ! isset($roundIds[$volunteer->roundId])) {
                throw EventValidationException::field('volunteers', 'A volunteer can be assigned only to a round of this event.');
            }

            if (isset($desired[$volunteer->scopeKey()])) {
                throw EventValidationException::field('volunteers', 'A volunteer can be assigned to the same round, or to the whole event, only once.');
            }

            $desired[$volunteer->scopeKey()] = $volunteer;
            $scope = $volunteer->roundId ?? 0;
            $primaries[$scope] = ($primaries[$scope] ?? 0) + ($volunteer->isPrimary ? 1 : 0);
        }

        if ($primaries !== [] && max($primaries) > 1) {
            throw EventValidationException::field('volunteers', 'Only one volunteer can be the primary volunteer of a round or of the whole event.');
        }

        return $desired;
    }

    /**
     * @param  array<string, VolunteerInputData>  $desired
     * @param  array<int, VolunteerData>  $known
     * @return array<int, AssignedVolunteerData>
     */
    private function sync(ActorData $actor, int $eventId, array $desired, array $known): array
    {
        $event = Event::query()->lockForUpdate()->findOrFail($eventId);

        $existing = [];

        $stored = VolunteerAssignment::query()
            ->where('event_id', $event->id)
            ->get(['id', 'event_id', 'round_id', 'user_id', 'is_primary']);

        foreach ($stored as $assignment) {
            $existing[($assignment->round_id ?? 0).':'.$assignment->user_id] = $assignment;
        }

        $added = array_diff_key($desired, $existing);

        foreach ($added as $volunteer) {
            if (! $known[$volunteer->userId]->active) {
                throw EventValidationException::field('volunteers', 'A deactivated volunteer cannot be assigned to an event.');
            }
        }

        $removed = [];
        $demoted = [];
        $promoted = [];

        foreach ($existing as $key => $assignment) {
            $wanted = $desired[$key] ?? null;

            if (! $wanted instanceof VolunteerInputData) {
                $removed[] = $assignment->id;
            } elseif ($assignment->is_primary && ! $wanted->isPrimary) {
                $demoted[] = $assignment->id;
            } elseif (! $assignment->is_primary && $wanted->isPrimary) {
                $promoted[] = $assignment->id;
            }
        }

        if ($removed === [] && $demoted === [] && $promoted === [] && $added === []) {
            return $this->describeAll($desired, $known);
        }

        $before = $this->format(array_map(
            static fn (VolunteerAssignment $assignment): VolunteerInputData => new VolunteerInputData($assignment->user_id, $assignment->is_primary, $assignment->round_id),
            $existing,
        ));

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

        $this->announce($event, $added, $existing, $desired);

        return $this->describeAll($desired, $known);
    }

    /**
     * @param  array<string, VolunteerInputData>  $added
     * @param  array<string, VolunteerAssignment>  $existing
     * @param  array<string, VolunteerInputData>  $desired
     */
    private function announce(Event $event, array $added, array $existing, array $desired): void
    {
        $changes = [];

        foreach ($added as $volunteer) {
            $changes[$volunteer->userId]['added'][] = $volunteer->roundId ?? 0;
        }

        foreach ($existing as $key => $assignment) {
            if (! isset($desired[$key])) {
                $changes[$assignment->user_id]['removed'][] = $assignment->round_id ?? 0;
            }
        }

        foreach ($changes as $userId => $change) {
            $addedScopes = $change['added'] ?? [];
            $removedScopes = $change['removed'] ?? [];

            $this->dispatcher->dispatch(new VolunteerAssignmentChanged(
                editionId: $event->edition_id,
                eventId: $event->id,
                volunteerUserId: $userId,
                addedRoundIds: array_values(array_filter($addedScopes, static fn (int $scope): bool => $scope !== 0)),
                removedRoundIds: array_values(array_filter($removedScopes, static fn (int $scope): bool => $scope !== 0)),
                wholeEventAdded: in_array(0, $addedScopes, true),
                wholeEventRemoved: in_array(0, $removedScopes, true),
            ));
        }
    }

    /**
     * @param  array<string, VolunteerInputData>  $added
     */
    private function insert(int $eventId, array $added): void
    {
        if ($added === []) {
            return;
        }

        $now = $this->clock->now();
        $rows = [];

        foreach ($added as $volunteer) {
            $rows[] = [
                'event_id' => $eventId,
                'round_id' => $volunteer->roundId,
                'user_id' => $volunteer->userId,
                'is_primary' => $volunteer->isPrimary,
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
     * @param  array<string, VolunteerInputData>  $volunteers
     * @return list<array{user_id: int, round_id: int|null, is_primary: bool}>
     */
    private function format(array $volunteers): array
    {
        $rows = [];

        foreach ($volunteers as $volunteer) {
            $rows[] = ['user_id' => $volunteer->userId, 'round_id' => $volunteer->roundId, 'is_primary' => $volunteer->isPrimary];
        }

        usort($rows, static fn (array $left, array $right): int => [$left['round_id'] ?? 0, $left['user_id']] <=> [$right['round_id'] ?? 0, $right['user_id']]);

        return $rows;
    }

    /**
     * @param  array<string, VolunteerInputData>  $desired
     * @param  array<int, VolunteerData>  $known
     * @return array<int, AssignedVolunteerData>
     */
    private function describeAll(array $desired, array $known): array
    {
        $assigned = [];

        foreach ($desired as $volunteer) {
            $user = $known[$volunteer->userId];
            $assigned[] = new AssignedVolunteerData($volunteer->userId, $user->name, $user->username, $volunteer->isPrimary, $volunteer->roundId);
        }

        usort($assigned, static fn (AssignedVolunteerData $left, AssignedVolunteerData $right): int => [$left->roundId ?? 0, $left->name, $left->userId] <=> [$right->roundId ?? 0, $right->name, $right->userId]);

        return $assigned;
    }
}
