<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Submissions\DTOs\VolunteerEventDetailData;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Models\Queries\VolunteerResultQueries;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Policies\SubmissionAbilities;
use App\Features\Submissions\Support\SubmissionAuthorizer;
use App\Features\Submissions\Support\SubmissionPreconditions;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;

#[RequiresAbility(SubmissionAbilities::VIEW_EVENT)]
final readonly class ShowVolunteerEventAction
{
    public function __construct(
        private SubmissionAuthorizer $authorizer,
        private EventsForVolunteer $volunteers,
        private RoundCatalog $rounds,
        private VolunteerResultQueries $queries,
    ) {}

    public function execute(ActorData $actor, int $eventId): VolunteerEventDetailData
    {
        $this->authorizer->authorize($actor, 'viewEvent', ResultVersion::class, AuditSubject::Event, SubmissionAbilities::VIEW_EVENT, $eventId);

        $event = $this->volunteers->find((int) $actor->id, $eventId);

        if (! $event instanceof VolunteerEventData) {
            $this->authorizer->refuse($actor, AuditSubject::Event, $eventId, null, SubmissionPreconditions::NOT_ASSIGNED, NotFoundException::for('event'));
        }

        return new VolunteerEventDetailData($event, $this->queries->latestForEvent($eventId), $this->rounds->forEvent($event->event->id));
    }
}
