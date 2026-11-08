<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support\Composers;

use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Notifications\DTOs\LinkTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Support\ComposerContext;
use App\Features\Notifications\Support\ContextLoader;
use App\Features\Notifications\Support\PlanFactory;
use App\Features\Notifications\Support\RecipientResolver;

final readonly class JudgingComposer
{
    private const array STAFF = [RecipientGroup::Organizer, RecipientGroup::Tabulator, RecipientGroup::Publication];

    private const array BLOCKED_REASONS = [
        'method_unset' => 'the judging method is not set',
        'method_not_implemented' => 'the judging method is not available yet',
        'setup_incomplete' => 'the scale or the criteria are not set',
        'result_refused' => 'the result could not be created',
    ];

    private const string UNKNOWN_BLOCKED_REASON = 'the round could not be tabulated';

    public function __construct(
        private ContextLoader $contexts,
        private PlanFactory $plans,
        private RecipientResolver $recipients,
    ) {}

    /**
     * @return list<PlannedNotification>
     */
    public function roundLocked(JudgeRoundLocked $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $target = new LinkTarget(null, $event->eventId, $event->roundId, $event->judgeAssignmentId);
        $type = NotificationType::JudgeRoundLocked;
        $progress = "{$event->lockedCount} of {$event->activeJudgeCount} judges have locked their scores.";

        return [
            ...$this->plans->staff($context, $type, self::STAFF, "{$label}: {$progress}", $target),
            ...$this->plans->plan($context, $type, $this->recipients->judge($event->judgeAssignmentId), "Your scores for {$label} are locked.", $target),
        ];
    }

    /**
     * @return list<PlannedNotification>
     */
    public function tabulated(RoundTabulated $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $scope = $event->isFinalRanking ? 'final ranking' : 'round';
        $target = new LinkTarget($event->resultVersionId, $event->eventId, $event->roundId);

        return $this->plans->staff(
            $context,
            NotificationType::RoundTabulated,
            self::STAFF,
            "{$context->eventLabel()} {$scope} tabulated and sent for review.",
            $target,
        );
    }

    /**
     * @return list<PlannedNotification>
     */
    public function blocked(TabulationBlocked $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $reason = self::BLOCKED_REASONS[$event->reason] ?? self::UNKNOWN_BLOCKED_REASON;
        $target = new LinkTarget(null, $event->eventId, $event->roundId);

        return $this->plans->staff(
            $context,
            NotificationType::TabulationBlocked,
            [RecipientGroup::Organizer, RecipientGroup::Tabulator],
            "{$context->eventLabel()} could not be tabulated: {$reason}.",
            $target,
        );
    }

    /**
     * @return list<PlannedNotification>
     */
    public function unlocked(JudgeUnlocked $event): array
    {
        $context = $this->contexts->forEvent($event->editionId, $event->eventId);

        if (! $context instanceof ComposerContext) {
            return [];
        }

        $label = $context->eventLabel();
        $target = new LinkTarget(null, $event->eventId, $event->roundId, $event->judgeAssignmentId);
        $type = NotificationType::JudgeUnlocked;

        return [
            ...$this->plans->staff($context, $type, [RecipientGroup::Organizer, RecipientGroup::Tabulator], "A judge's round for {$label} was unlocked.", $target),
            ...$this->plans->plan($context, $type, $this->recipients->judge($event->judgeAssignmentId), "Your round for {$label} was unlocked. You can change your scores again.", $target),
        ];
    }
}
