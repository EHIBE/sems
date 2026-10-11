<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\Actions\RecordDeliveryAction;
use App\Features\Notifications\DTOs\DeliveryRecord;
use App\Features\Notifications\DTOs\DeliveryTarget;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use Closure;
use Throwable;

final readonly class DeliveryAttempt
{
    public function __construct(private RecordDeliveryAction $log) {}

    /**
     * @param  list<DeliveryTarget>  $targets
     * @param  Closure(): void  $send
     */
    public function track(PlannedNotification $plan, NotificationChannel $channel, array $targets, int $attempt, Closure $send): void
    {
        try {
            $send();
        } catch (Throwable $throwable) {
            $this->log->execute($this->record($plan, $channel, DeliveryStatus::Failed, $targets, $attempt, ErrorSummary::of($throwable)));

            throw $throwable;
        }

        $this->log->execute($this->record($plan, $channel, DeliveryStatus::Sent, $targets, $attempt));
    }

    /**
     * @param  list<DeliveryTarget>  $targets
     */
    public function skip(PlannedNotification $plan, NotificationChannel $channel, array $targets, int $attempt, string $reason): void
    {
        $this->log->execute($this->record($plan, $channel, DeliveryStatus::Skipped, $targets, $attempt, $reason));
    }

    /**
     * @param  list<DeliveryTarget>  $targets
     */
    private function record(
        PlannedNotification $plan,
        NotificationChannel $channel,
        DeliveryStatus $status,
        array $targets,
        int $attempt,
        ?string $error = null,
    ): DeliveryRecord {
        return new DeliveryRecord(
            type: $plan->message->type,
            channel: $channel,
            status: $status,
            attempts: $attempt,
            targets: $targets,
            editionId: $plan->message->editionId,
            subjectId: $plan->subjectId,
            error: $error,
        );
    }
}
