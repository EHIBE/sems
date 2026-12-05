<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support\Composers;

use App\Features\Editions\Support\WeightFormat;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Contracts\RoundSchedule;
use App\Features\Events\DTOs\ScheduledRoundData;
use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Events\VolunteerAssignmentChanged;
use App\Features\Events\Support\PointsFormat;
use App\Features\Health\Events\AdminAlertRaised;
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
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Verification\Events\QueueAgeExceeded;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final readonly class OperationsComposer
{
    private const array STAFF = [RecipientGroup::Organizer, RecipientGroup::Tabulator, RecipientGroup::Publication];

    private const string PLACEMENT_FORMAT = 'D j M, H:i';

    private const int ALERT_STATUS_LIMIT = 32;

    public function __construct(
        private ContextLoader $contexts,
        private PlanFactory $plans,
        private RecipientResolver $recipients,
        private DisplayTime $time,
        private EventCatalog $catalog,
        private RoundSchedule $rounds,
    ) {}

    /**
     * @return list<PlannedNotification>
     */
    public function deductionReported(DeductionReported $event): array
    {
        $context = $event->eventId === null ? $this->contexts->forEdition($event->editionId) : $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $team = 'Team '.$event->teamId;
        $target = $context->eventLabel();
        $eventIds = $event->eventId === null ? [] : [$event->eventId];

        if ($event->eventId === null && $event->isAddition) {
            $target = 'the whole edition';

            foreach ($this->catalog->forEdition($event->editionId) as $editionEvent) {
                $eventIds[] = $editionEvent->id;
            }
        } elseif ($event->eventId === null) {
            $target = 'a category total';

            foreach ($this->catalog->forEdition($event->editionId) as $categoryEvent) {
                if ($categoryEvent->categoryId === $event->categoryId) {
                    $target = $categoryEvent->categoryName.' total';
                    $eventIds[] = $categoryEvent->id;
                }
            }
        }

        foreach ($this->catalog->entriesForEvents($eventIds) as $entries) {
            foreach ($entries as $entry) {
                if ($entry->teamId === $event->teamId) {
                    $team = $entry->teamCode;
                }
            }
        }

        if ($event->isAddition) {
            $summary = "Addition report for {$team} in {$target}: ".PointsFormat::toDecimal($event->pointsTenths)." points, {$event->guidelineArticle}.";

            return $this->plans->staff($context, NotificationType::DeductionReported, [RecipientGroup::Tabulator], $summary, new LinkTarget(null, $event->eventId, null, $event->deductionReportId));
        }

        $amount = $event->percentHundredths === null ? PointsFormat::toDecimal($event->pointsTenths).' points' : WeightFormat::toDecimal($event->percentHundredths).' % of the segment score';
        $summary = "Deduction report for {$team} in {$target}: {$amount}, {$event->guidelineArticle}.";

        return $this->plans->staff($context, NotificationType::DeductionReported, [RecipientGroup::Tabulator], $summary, new LinkTarget(null, $event->eventId, null, $event->deductionReportId));
    }

    /**
     * @return list<PlannedNotification>
     */
    public function scheduleChanged(ScheduleChanged $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $summary = $this->rescheduled($context->eventLabel(), $event->before, $event->after);
        $target = new LinkTarget(null, $event->eventId);
        $type = NotificationType::ScheduleChanged;

        return [
            ...$this->plans->staff($context, $type, self::STAFF, $summary, $target),
            ...$this->plans->plan($context, $type, $this->recipients->assignedVolunteers($event->eventId), $summary, $target),
            ...$this->plans->plan($context, $type, $this->recipients->assignedJudges($event->eventId), $summary, $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function assignmentChanged(VolunteerAssignmentChanged $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $names = array_map(static fn (ScheduledRoundData $round): string => $round->name, $this->rounds->findMany([...$event->addedRoundIds, ...$event->removedRoundIds]));
        $label = $context->eventLabel();
        $added = $this->scopes($event->wholeEventAdded, $event->addedRoundIds, $names);
        $removed = $this->scopes($event->wholeEventRemoved, $event->removedRoundIds, $names);
        $sentences = [];

        if ($added !== '') {
            $sentences[] = "You were assigned to {$added} of {$label}.";
        }

        if ($removed !== '') {
            $sentences[] = "You were removed from {$removed} of {$label}.";
        }

        $type = $added === '' ? NotificationType::VolunteerUnassigned : NotificationType::VolunteerAssigned;
        $target = $added === '' ? new LinkTarget : new LinkTarget(null, $event->eventId);

        return $this->plans->plan($context, $type, $this->recipients->owner($event->volunteerUserId), implode(' ', $sentences), $target);
    }

    /**
     * @param  list<int>  $roundIds
     * @param  array<int, string>  $names
     */
    private function scopes(bool $wholeEvent, array $roundIds, array $names): string
    {
        $parts = $wholeEvent ? ['the whole event'] : [];

        foreach ($roundIds as $roundId) {
            $parts[] = $names[$roundId] ?? 'a round';
        }

        return SummaryText::excerpt(implode(', ', $parts), SummaryText::REASON_LIMIT);
    }

    /**
     * @return list<PlannedNotification>
     */
    public function releaseCompleted(ReleaseCompleted $event): array
    {
        if ($event->versionsReleased < 1) {
            return [];
        }

        $context = $this->contexts->forEdition($event->editionId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $released = SummaryText::count($event->versionsReleased, 'result', 'results');

        return $this->plans->staff(
            $context,
            NotificationType::ReleaseCompleted,
            self::STAFF,
            "Public ranking updated: {$released} released.",
            new LinkTarget(subjectId: $event->version),
            $event->releasedAt,
        );
    }

    /**
     * @return list<PlannedNotification>
     */
    public function queueAgeExceeded(QueueAgeExceeded $event): array
    {
        $context = $this->contexts->forEdition($event->editionId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        return $this->plans->staff(
            $context,
            NotificationType::QueueAgeExceeded,
            [RecipientGroup::Organizer, RecipientGroup::Tabulator],
            "Verification queue: the oldest result has waited {$event->ageMinutes} minutes (limit {$event->thresholdMinutes}).",
            new LinkTarget($event->oldestVersionId),
        );
    }

    /**
     * @return list<PlannedNotification>
     */
    public function healthAlert(AdminAlertRaised $event): array
    {
        $severity = SummaryText::excerpt(ucfirst(strtolower($event->severity)), self::ALERT_STATUS_LIMIT);

        return $this->plans->staff(
            $this->contexts->system(),
            NotificationType::HealthAlert,
            [RecipientGroup::Admin],
            SummaryText::excerpt($event->message, SummaryText::ALERT_LIMIT),
            new LinkTarget,
            null,
            $severity === '' ? null : $severity,
        );
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function rescheduled(string $label, array $before, array $after): string
    {
        $now = $this->placement($after);

        if ($now === null) {
            return "{$label} schedule changed.";
        }

        $was = $this->placement($before);

        return $was === null
            ? "{$label} was rescheduled to {$now}."
            : "{$label} was rescheduled to {$now}. It was {$was}.";
    }

    /**
     * @param  array<string, mixed>  $placement
     */
    private function placement(array $placement): ?string
    {
        $startsAt = $placement['starts_at'] ?? null;

        if (! is_string($startsAt)) {
            return null;
        }

        try {
            $moment = CarbonImmutable::parse($startsAt);
        } catch (InvalidFormatException) {
            return null;
        }

        $when = $this->time->format($moment, self::PLACEMENT_FORMAT);
        $venue = $placement['venue'] ?? null;

        return is_string($venue) && $venue !== '' ? "{$when} at {$venue}" : $when;
    }
}
