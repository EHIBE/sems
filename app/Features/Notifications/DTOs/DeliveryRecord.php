<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\NotificationType;

final readonly class DeliveryRecord
{
    /**
     * @param  list<DeliveryTarget>  $targets
     */
    public function __construct(
        public NotificationType $type,
        public NotificationChannel $channel,
        public DeliveryStatus $status,
        public int $attempts,
        public array $targets,
        public ?int $editionId = null,
        public ?int $subjectId = null,
        public ?string $error = null,
    ) {}
}
