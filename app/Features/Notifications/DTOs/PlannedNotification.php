<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class PlannedNotification
{
    public function __construct(
        public string $deliveryKey,
        public NotificationMessage $message,
        public Audience $audience,
        public bool $isRehearsal,
        public ?int $subjectId = null,
    ) {}
}
