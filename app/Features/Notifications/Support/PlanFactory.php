<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\DTOs\Audience;
use App\Features\Notifications\DTOs\LinkTarget;
use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Enums\RecipientGroup;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final readonly class PlanFactory
{
    public function __construct(
        private RecipientResolver $recipients,
        private DeepLinks $links,
        private DisplayTime $time,
    ) {}

    /**
     * @param  list<RecipientGroup>  $groups
     * @return list<PlannedNotification>
     */
    public function staff(
        ComposerContext $context,
        NotificationType $type,
        array $groups,
        string $summary,
        LinkTarget $target,
        ?CarbonImmutable $occurredAt = null,
        ?string $status = null,
    ): array {
        $plans = [];

        foreach ($groups as $group) {
            if ($group === RecipientGroup::Organizer && ! $type->reachesOrganizer()) {
                continue;
            }

            array_push($plans, ...$this->plan($context, $type, $this->recipients->staff($group), $summary, $target, $occurredAt, $status));
        }

        return $plans;
    }

    /**
     * @return list<PlannedNotification>
     */
    public function plan(
        ComposerContext $context,
        NotificationType $type,
        ?Audience $audience,
        string $summary,
        LinkTarget $target,
        ?CarbonImmutable $occurredAt = null,
        ?string $status = null,
    ): array {
        if (! $audience instanceof Audience || $audience->isEmpty()) {
            return [];
        }

        $message = new NotificationMessage(
            type: $type,
            editionId: $context->edition?->id,
            editionName: $context->edition?->name,
            eventName: $context->event?->name,
            category: $context->event?->categoryName,
            status: $status ?? $type->status(),
            summary: $summary,
            url: $this->links->url($audience->group, $type, $target),
            occurredAt: $this->time->in($occurredAt ?? $this->time->now()),
        );

        return [new PlannedNotification((string) Str::uuid(), $message, $audience, $context->isRehearsal(), $target->subject())];
    }
}
