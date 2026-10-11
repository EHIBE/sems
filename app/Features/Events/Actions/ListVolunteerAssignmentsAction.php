<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\VolunteerAssignmentData;
use App\Features\Events\Enums\VolunteerBucket;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Support\EventAuthorizer;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility('events.assignments.view_own')]
final readonly class ListVolunteerAssignmentsAction
{
    public function __construct(
        private EventAuthorizer $authorizer,
        private EventsForVolunteer $events,
    ) {}

    /**
     * @return array<int, VolunteerAssignmentData>
     */
    public function execute(ActorData $actor, ?VolunteerBucket $bucket): array
    {
        $this->authorizer->authorize(
            $actor,
            'viewOwn',
            VolunteerAssignment::class,
            AuditSubject::Event,
            'events.assignments.view_own',
        );

        return $this->events->assignments($actor->id ?? throw new ForbiddenException, $bucket);
    }
}
