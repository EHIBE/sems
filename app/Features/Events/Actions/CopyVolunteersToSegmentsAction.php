<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\CopyVolunteersData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility('events.assignments.save')]
final readonly class CopyVolunteersToSegmentsAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private ConnectionInterface $database,
        private AssignVolunteersAction $assign,
    ) {}

    /**
     * @return int The number of new assignments
     */
    public function execute(ActorData $actor, CopyVolunteersData $input): int
    {
        $this->authorizer->authorize($actor, 'update', VolunteerAssignment::class, AuditSubject::Event, 'events.assignments.save', $input->pageantId);

        if ($input->userIds === []) {
            throw InvalidSegmentException::field('user_ids', 'Choose one or more volunteers.');
        }

        /** @var int $added */
        $added = $this->database->transaction(fn (): int => $this->copy($actor, $input));

        return $added;
    }

    private function copy(ActorData $actor, CopyVolunteersData $input): int
    {
        $pageant = Event::query()->lockForUpdate()->find($input->pageantId);

        if (! $pageant instanceof Event || ! $pageant->is_pageant) {
            throw InvalidSegmentException::notAPageant();
        }

        $segments = $pageant->segments()->whereIn('id', $input->segmentIds)->orderBy('id')->get(['id']);

        if ($input->segmentIds === [] || $segments->count() !== count($input->segmentIds)) {
            throw InvalidSegmentException::field('segment_ids', 'Choose one or more segments of this pageant.');
        }

        $added = 0;

        foreach ($segments as $segment) {
            $added += $this->copyTo($actor, $segment->id, $input->userIds);
        }

        return $added;
    }

    /**
     * @param  list<int>  $userIds
     */
    private function copyTo(ActorData $actor, int $segmentId, array $userIds): int
    {
        $desired = [];

        foreach (VolunteerAssignment::query()->where('event_id', $segmentId)->get(['user_id', 'round_id', 'is_primary']) as $assignment) {
            $volunteer = new VolunteerInputData($assignment->user_id, $assignment->is_primary, $assignment->round_id);
            $desired[$volunteer->scopeKey()] = $volunteer;
        }

        $before = count($desired);

        foreach ($userIds as $userId) {
            $volunteer = new VolunteerInputData($userId);
            $desired[$volunteer->scopeKey()] ??= $volunteer;
        }

        if (count($desired) === $before) {
            return 0;
        }

        $this->assign->execute($actor, new AssignVolunteersData($segmentId, array_values($desired)));

        return count($desired) - $before;
    }
}
