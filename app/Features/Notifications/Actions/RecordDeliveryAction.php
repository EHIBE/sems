<?php

declare(strict_types=1);

namespace App\Features\Notifications\Actions;

use App\Features\Notifications\DTOs\DeliveryRecord;
use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Support\ErrorSummary;
use App\Shared\Support\Clock;

final readonly class RecordDeliveryAction
{
    private const int CHUNK = 200;

    public function __construct(private Clock $clock) {}

    public function execute(DeliveryRecord $record): void
    {
        if ($record->targets === []) {
            return;
        }

        $now = $this->clock->now();
        $error = $record->error === null ? null : ErrorSummary::trim($record->error);
        $rows = array_map(
            static fn (DeliveryTarget $target): array => [
                'edition_id' => $record->editionId,
                'notification_type' => $record->type->value,
                'channel' => $record->channel->value,
                'recipient_type' => $target->type,
                'recipient_id' => $target->id,
                'subject_id' => $record->subjectId,
                'status' => $record->status->value,
                'attempts' => max(1, $record->attempts),
                'error' => $error,
                'created_at' => $now,
            ],
            $record->targets,
        );

        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            NotificationLogEntry::query()->insert($chunk);
        }
    }
}
