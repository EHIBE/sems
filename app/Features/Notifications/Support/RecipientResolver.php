<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Accounts\Contracts\RecipientsForRole;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Notifications\DTOs\Audience;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Shared\Authorization\Role;

final readonly class RecipientResolver
{
    public function __construct(
        private RecipientsForRole $roles,
        private EventsForVolunteer $volunteers,
        private JudgeSeats $seats,
    ) {}

    public function staff(RecipientGroup $group): ?Audience
    {
        $role = $group->staffRole();

        if (! $role instanceof Role) {
            return null;
        }

        return new Audience($group, array_values($this->roles->userIds($role)));
    }

    public function owner(?int $userId): ?Audience
    {
        if ($userId === null) {
            return null;
        }

        if (! in_array($userId, $this->roles->userIds(Role::Volunteer), true)) {
            return null;
        }

        return new Audience(RecipientGroup::Volunteer, [$userId]);
    }

    public function assignedVolunteers(int $eventId): Audience
    {
        $assigned = array_intersect(
            $this->volunteers->assignedUserIds($eventId),
            $this->roles->userIds(Role::Volunteer),
        );

        return new Audience(RecipientGroup::AssignedVolunteers, array_values($assigned));
    }

    public function judge(int $assignmentId): Audience
    {
        return new Audience(RecipientGroup::Judge, [], [$assignmentId]);
    }

    public function assignedJudges(int $eventId): Audience
    {
        return new Audience(RecipientGroup::AssignedJudges, [], $this->seats->activeAssignmentIds($eventId));
    }
}
