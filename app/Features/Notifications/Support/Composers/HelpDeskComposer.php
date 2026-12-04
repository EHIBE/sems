<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support\Composers;

use App\Features\Notifications\DTOs\Audience;
use App\Features\Notifications\DTOs\LinkTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use App\Features\Notifications\Support\ContextLoader;
use App\Features\Notifications\Support\PlanFactory;
use App\Features\Notifications\Support\SummaryText;
use App\Features\Settings\Events\HelpTicketAnswered;
use App\Features\Settings\Events\HelpTicketOpened;

final readonly class HelpDeskComposer
{
    public function __construct(
        private ContextLoader $contexts,
        private PlanFactory $plans,
    ) {}

    /**
     * @return list<PlannedNotification>
     */
    public function opened(HelpTicketOpened $event): array
    {
        $summary = SummaryText::excerpt("{$event->requesterName} ({$event->panel}) asked for help: {$event->subject}", SummaryText::ALERT_LIMIT);

        return $this->plans->staff(
            $this->contexts->system(),
            NotificationType::HelpTicketOpened,
            [RecipientGroup::Admin],
            $summary,
            new LinkTarget(subjectId: $event->ticketId),
        );
    }

    /**
     * @return list<PlannedNotification>
     */
    public function answered(HelpTicketAnswered $event): array
    {
        $group = RecipientGroup::tryFrom($event->panel);

        if (! $group instanceof RecipientGroup || ! $group->isStaff()) {
            return [];
        }

        return $this->plans->plan(
            $this->contexts->system(),
            NotificationType::HelpTicketAnswered,
            new Audience($group, [$event->requesterId]),
            SummaryText::excerpt("The administrators answered your help ticket: {$event->subject}", SummaryText::ALERT_LIMIT),
            new LinkTarget(subjectId: $event->ticketId),
        );
    }
}
