<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support\Composers;

use App\Features\Accounts\Contracts\ActorLookup;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Notifications\DTOs\LinkTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Support\ComposerContext;
use App\Features\Notifications\Support\ContextLoader;
use App\Features\Notifications\Support\DisplayTime;
use App\Features\Notifications\Support\PlanFactory;
use App\Features\Notifications\Support\RecipientResolver;
use App\Features\Notifications\Support\SummaryText;
use App\Features\Submissions\Events\ForfeitReported;
use App\Features\Submissions\Events\LateEvidenceAttached;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Events\ResultLocked;
use App\Features\Verification\Events\ResultOpenedForReview;
use App\Features\Verification\Events\ResultRejected;
use App\Features\Verification\Events\ResultReopened;
use App\Shared\Authorization\ActorData;
use App\Shared\Settings\Branding;
use Carbon\CarbonImmutable;

final readonly class ResultComposer
{
    private const array STAFF = [RecipientGroup::Organizer, RecipientGroup::Tabulator, RecipientGroup::Publication];

    public function __construct(
        private ContextLoader $contexts,
        private PlanFactory $plans,
        private RecipientResolver $recipients,
        private ActorLookup $actors,
        private EventCatalog $catalog,
        private DisplayTime $time,
        private Branding $branding,
    ) {}

    /**
     * @return list<PlannedNotification>
     */
    public function submitted(ResultSubmitted $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $version = $event->versionNumber > 1 ? ' (version '.$event->versionNumber.')' : '';
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);
        $type = NotificationType::ResultSubmitted;

        return [
            ...$this->plans->staff($context, $type, self::STAFF, "{$label} {$scope} submitted{$version}.", $target),
            ...$this->plans->plan($context, $type, $this->recipients->owner($event->submittedByUserId), "Your {$scope} for {$label} was received{$version}.", $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function underReview(ResultOpenedForReview $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);
        $type = NotificationType::ResultUnderReview;
        $claimant = $this->actors->find($event->claimedByUserId);
        $claimedBy = $claimant instanceof ActorData ? $claimant->name : $this->branding->panelLabel('tabulator');
        $plain = "{$label} {$scope} is under review.";
        $volunteers = $event->volunteerUserId === null
            ? $this->recipients->assignedVolunteers($event->eventId)
            : $this->recipients->owner($event->volunteerUserId);

        return [
            ...$this->plans->staff($context, $type, [RecipientGroup::Tabulator], "{$label} {$scope} is under review by {$claimedBy}.", $target),
            ...$this->plans->staff($context, $type, [RecipientGroup::Publication], $plain, $target),
            ...$this->plans->plan($context, $type, $volunteers, $plain, $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function approved(ResultApproved $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);
        $type = NotificationType::ResultApproved;
        $summary = $event->corrected ? "{$label} {$scope} verified after a correction." : "{$label} {$scope} verified.";

        if ($event->roundId === null) {
            $summary .= $event->releaseAt instanceof CarbonImmutable
                ? ' Public release at '.$this->time->clockTime($event->releaseAt, $this->time->now()).'.'
                : ' Not scheduled for public release.';
        }

        return [
            ...$this->plans->staff($context, $type, self::STAFF, $summary, $target),
            ...$this->plans->plan($context, $type, $this->recipients->owner($event->volunteerUserId), $summary, $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function corrected(ResultCorrected $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);
        $type = NotificationType::ResultCorrected;
        $reason = SummaryText::excerpt($event->reason, SummaryText::REASON_LIMIT);
        $changes = SummaryText::changes($event->changes);
        $changed = $changes === '' ? '' : " Changes: {$changes}.";

        $tabulator = $this->branding->panelLabel('tabulator');

        return [
            ...$this->plans->staff($context, $type, self::STAFF, "{$label} {$scope} corrected by {$tabulator}.", $target),
            ...$this->plans->plan($context, $type, $this->recipients->owner($event->volunteerUserId), "{$tabulator} corrected your {$scope} for {$label}.{$changed} Reason: {$reason}", $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function rejected(ResultRejected $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);
        $type = NotificationType::ResultRejected;
        $reason = SummaryText::excerpt($event->reason, SummaryText::REASON_LIMIT);

        return [
            ...$this->plans->staff($context, $type, self::STAFF, "{$label} {$scope} rejected.", $target),
            ...$this->plans->plan($context, $type, $this->recipients->owner($event->volunteerUserId), "Your {$scope} for {$label} was rejected. Reason: {$reason}", $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function reopened(ResultReopened $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $scope = SummaryText::scope($event->roundId);
        $target = new LinkTarget($event->versionId, $event->eventId, $event->roundId);

        return $this->plans->staff($context, NotificationType::ResultReopened, self::STAFF, "{$label} {$scope} reopened by {$this->branding->panelLabel('tabulator')}.", $target);
    }

    /**
     * @return list<PlannedNotification>
     */
    public function locked(ResultLocked $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $target = new LinkTarget($event->versionId, $event->eventId);

        return $this->plans->staff($context, NotificationType::ResultLocked, self::STAFF, "{$context->eventLabel()} results locked.", $target);
    }

    /**
     * @return list<PlannedNotification>
     */
    public function lateEvidence(LateEvidenceAttached $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $target = new LinkTarget($event->versionId, $event->eventId);

        return $this->plans->staff($context, NotificationType::ResultLateEvidence, [RecipientGroup::Tabulator], "A late photo was attached to the {$context->eventLabel()} result.", $target);
    }

    /**
     * @return list<PlannedNotification>
     */
    public function forfeitReported(ForfeitReported $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $team = $this->teamOf($event->eventId, $event->eventEntryId);
        $subject = $team === null ? "in {$label}" : "for {$team} in {$label}";
        $target = new LinkTarget(null, $event->eventId, null, $event->forfeitReportId);
        $type = NotificationType::ForfeitReported;

        return [
            ...$this->plans->staff($context, $type, self::STAFF, "Forfeit reported {$subject}.", $target),
            ...$this->plans->plan($context, $type, $this->recipients->owner($event->reportedByUserId), "Your forfeit report {$subject} was received.", $target),
        ];
    }

    private function teamOf(int $eventId, int $entryId): ?string
    {
        foreach ($this->catalog->entries($eventId) as $entry) {
            if ($entry->id === $entryId) {
                return $entry->teamCode;
            }
        }

        return null;
    }
}
