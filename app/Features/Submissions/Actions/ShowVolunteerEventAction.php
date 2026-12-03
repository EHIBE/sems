<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\VolunteerEventData;
use App\Features\Events\Support\SessionRules;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Support\DecidingMatch;
use App\Features\Scoring\Support\RoundSides;
use App\Features\Scoring\Support\SkippedRounds;
use App\Features\Submissions\DTOs\VolunteerEventDetailData;
use App\Features\Submissions\DTOs\VolunteerLatestData;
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
        private SkippedRounds $skipped,
        private RoundSides $sides,
        private SessionRules $schedule,
        private VolunteerResultQueries $queries,
    ) {}

    public function execute(ActorData $actor, int $eventId): VolunteerEventDetailData
    {
        $this->authorizer->authorize($actor, 'viewEvent', ResultVersion::class, AuditSubject::Event, SubmissionAbilities::VIEW_EVENT, $eventId);

        $event = $this->volunteers->find((int) $actor->id, $eventId);

        if (! $event instanceof VolunteerEventData) {
            $this->authorizer->refuse($actor, AuditSubject::Event, $eventId, null, SubmissionPreconditions::NOT_ASSIGNED, NotFoundException::for('event'));
        }

        $scopes = $this->volunteers->assignedScopes((int) $actor->id, $event->event->id);
        $eventRounds = $this->rounds->forEvent($event->event->id);
        $notNeeded = $this->skipped->notNeeded($eventRounds);
        $rounds = array_values(array_filter(
            $eventRounds,
            static fn (RoundData $round): bool => ! in_array($round->id, $notNeeded, true) && ($scopes->covers($round->id) || ($scopes->wholeEvent && $round->kind === RoundKind::Judged)),
        ));
        $visible = array_map(static fn (RoundData $round): int => $round->id, $rounds);
        $latest = array_values(array_filter(
            $this->queries->latestForEvent($eventId),
            static fn (VolunteerLatestData $version): bool => $version->roundId === null ? $scopes->wholeEvent : in_array($version->roundId, $visible, true),
        ));

        return new VolunteerEventDetailData(
            event: $event,
            latest: $latest,
            rounds: $rounds,
            isWholeEvent: $scopes->wholeEvent,
            sides: $this->sides->resolve($rounds),
            venueNames: $this->schedule->venueOptions(),
            decidingRoundIds: array_values(array_map(
                static fn (RoundData $round): int => $round->id,
                array_filter($rounds, static fn (RoundData $round): bool => DecidingMatch::is($round, $eventRounds)),
            )),
        );
    }
}
