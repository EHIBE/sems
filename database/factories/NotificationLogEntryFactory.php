<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Notifications\Models\NotificationLogEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationLogEntry>
 */
final class NotificationLogEntryFactory extends Factory
{
    /**
     * @var class-string<NotificationLogEntry>
     */
    protected $model = NotificationLogEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'edition_id' => null,
            'notification_type' => NotificationType::ResultApproved->value,
            'channel' => NotificationChannel::Database,
            'recipient_type' => 'user',
            'recipient_id' => fake()->numberBetween(1, 500),
            'subject_id' => null,
            'status' => DeliveryStatus::Sent,
            'attempts' => 1,
            'error' => null,
            'created_at' => CarbonImmutable::now(),
        ];
    }

    public function forEdition(?int $editionId): static
    {
        return $this->state(fn (array $attributes): array => ['edition_id' => $editionId]);
    }

    public function aboutSubject(?int $subjectId): static
    {
        return $this->state(fn (array $attributes): array => ['subject_id' => $subjectId]);
    }

    public function ofType(NotificationType $type): static
    {
        return $this->state(fn (array $attributes): array => ['notification_type' => $type->value]);
    }

    public function onChannel(NotificationChannel $channel): static
    {
        return $this->state(fn (array $attributes): array => ['channel' => $channel]);
    }

    public function toRecipient(string $type, ?int $id): static
    {
        return $this->state(fn (array $attributes): array => ['recipient_type' => $type, 'recipient_id' => $id]);
    }

    public function failed(string $error, int $attempts = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliveryStatus::Failed,
            'attempts' => $attempts,
            'error' => $error,
        ]);
    }

    public function skipped(string $reason): static
    {
        return $this->state(fn (array $attributes): array => ['status' => DeliveryStatus::Skipped, 'error' => $reason]);
    }

    public function at(CarbonImmutable $at): static
    {
        return $this->state(fn (array $attributes): array => ['created_at' => $at]);
    }
}
