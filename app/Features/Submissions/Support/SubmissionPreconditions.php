<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Events\Contracts\EventAvailability;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\EventsForVolunteer;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Support\SkippedRounds;
use App\Features\Submissions\Exceptions\ForbiddenException;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Exceptions\VersionConflictException;
use App\Features\Submissions\Policies\SubmissionsAccess;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;

final readonly class SubmissionPreconditions
{
    public const string NOT_ASSIGNED = 'submissions.not_assigned';

    public const string JUDGED_RESULTS_ARE_AUTOMATIC = 'submissions.judged_results_are_automatic';

    public const string BRACKET_RANKING_IS_AUTOMATIC = 'submissions.bracket_ranking_is_automatic';

    public const string PAGEANT_RANKING_IS_AUTOMATIC = 'submissions.pageant_ranking_is_automatic';

    public function __construct(
        private EventCatalog $events,
        private EventAvailability $availability,
        private EventsForVolunteer $volunteers,
        private RoundCatalog $rounds,
        private SubmissionAuthorizer $authorizer,
        private SubmissionsAccess $access,
        private SkippedRounds $skipped,
    ) {}

    public function check(ActorData $actor, int $eventId, ?int $roundId): EventData
    {
        $event = $this->event($actor, $eventId);

        $this->guardScope($actor, $event, $roundId);
        $this->guardAssignedScope($actor, $event, $roundId);

        return $event;
    }

    private function guardAssignedScope(ActorData $actor, EventData $event, ?int $roundId): void
    {
        if ($actor->kind !== ActorKind::User || $this->volunteers->assignedScopes((int) $actor->id, $event->id)->covers($roundId)) {
            return;
        }

        $this->authorizer->refuse($actor, AuditSubject::Event, $event->id, $event->editionId, self::NOT_ASSIGNED, NotFoundException::for('event'));
    }

    public function event(ActorData $actor, int $eventId): EventData
    {
        $event = $this->known($actor, $eventId);

        $this->guardAcceptsResults($event);
        $this->guardEditionOpen($event);

        return $event;
    }

    public function attachable(ActorData $actor, int $eventId): EventData
    {
        $event = $this->known($actor, $eventId);

        $this->guardEditionOpen($event);

        return $event;
    }

    private function known(ActorData $actor, int $eventId): EventData
    {
        $event = $this->events->find($eventId);

        if (! $event instanceof EventData) {
            throw NotFoundException::for('event');
        }

        $this->guardAssignment($actor, $event);

        return $event;
    }

    private function guardAssignment(ActorData $actor, EventData $event): void
    {
        if ($actor->kind !== ActorKind::User || $this->volunteers->isAssigned((int) $actor->id, $event->id)) {
            return;
        }

        $this->authorizer->refuse($actor, AuditSubject::Event, $event->id, $event->editionId, self::NOT_ASSIGNED, NotFoundException::for('event'));
    }

    private function guardAcceptsResults(EventData $event): void
    {
        if (! $event->isScored) {
            throw InvalidResultException::forField('event_id', 'This event does not take results.');
        }

        if ($event->isLocked()) {
            throw VersionConflictException::eventLocked();
        }
    }

    private function guardEditionOpen(EventData $event): void
    {
        if (! $this->availability->acceptsResults($event->id)) {
            throw VersionConflictException::editionClosed();
        }
    }

    private function guardScope(ActorData $actor, EventData $event, ?int $roundId): void
    {
        $isJudgedScope = $event->isJudged;

        if ($roundId !== null) {
            $round = $this->rounds->find($roundId);

            if (! $round instanceof RoundData || $round->eventId !== $event->id) {
                throw InvalidResultException::forField('round_id', 'The round does not belong to this event.');
            }

            $isJudgedScope = $round->kind === RoundKind::Judged;

            if ($round->isConditional && $this->skipped->notNeeded([$round]) !== []) {
                throw InvalidResultException::forField('round_id', 'This match is not needed: the winners bracket champion already won the grand final.');
            }
        }

        if ($roundId === null && $event->competitionFormat->isGenerated() && ! $this->access->isSystem($actor)) {
            $this->authorizer->refuse(
                $actor,
                AuditSubject::Event,
                $event->id,
                $event->editionId,
                self::BRACKET_RANKING_IS_AUTOMATIC,
                ForbiddenException::bracketRankingIsAutomatic(),
            );
        }

        if ($event->isPageant && ! $this->access->isSystem($actor)) {
            $this->authorizer->refuse(
                $actor,
                AuditSubject::Event,
                $event->id,
                $event->editionId,
                self::PAGEANT_RANKING_IS_AUTOMATIC,
                ForbiddenException::pageantRankingIsAutomatic(),
            );
        }

        if ($isJudgedScope && ! $this->access->isSystem($actor)) {
            $this->authorizer->refuse(
                $actor,
                AuditSubject::Event,
                $event->id,
                $event->editionId,
                self::JUDGED_RESULTS_ARE_AUTOMATIC,
                ForbiddenException::judgedResultsAreAutomatic(),
            );
        }
    }
}
