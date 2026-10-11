<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

use App\Features\Notifications\Enums\NotificationType;
use Carbon\CarbonImmutable;

final readonly class NotificationMessage
{
    public function __construct(
        public NotificationType $type,
        public ?int $editionId,
        public ?string $editionName,
        public ?string $eventName,
        public ?string $category,
        public string $status,
        public string $summary,
        public string $url,
        public CarbonImmutable $occurredAt,
    ) {}

    /**
     * @return array{type: string, edition: string|null, event: string|null, category: string|null, status: string, summary: string, url: string, occurred_at: string}
     */
    public function toPayload(): array
    {
        return [
            'type' => $this->type->value,
            'edition' => $this->editionName,
            'event' => $this->eventName,
            'category' => $this->category,
            'status' => $this->status,
            'summary' => $this->summary,
            'url' => $this->url,
            'occurred_at' => $this->occurredAt->toIso8601String(),
        ];
    }
}
