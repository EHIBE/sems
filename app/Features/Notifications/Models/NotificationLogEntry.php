<?php

declare(strict_types=1);

namespace App\Features\Notifications\Models;

use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Database\Factories\NotificationLogEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $edition_id
 * @property string $notification_type
 * @property NotificationChannel $channel
 * @property string $recipient_type
 * @property int|null $recipient_id
 * @property int|null $subject_id
 * @property DeliveryStatus $status
 * @property int $attempts
 * @property string|null $error
 * @property CarbonImmutable $created_at
 *
 * @method static \Database\Factories\NotificationLogEntryFactory factory($count = null, $state = [])
 *
 * @mixin \Eloquent
 */
#[Fillable(['edition_id', 'notification_type', 'channel', 'recipient_type', 'recipient_id', 'subject_id', 'status', 'attempts', 'error', 'created_at'])]
final class NotificationLogEntry extends Model
{
    /** @use HasFactory<NotificationLogEntryFactory> */
    use HasFactory;

    public const ?string UPDATED_AT = null;

    protected $table = 'notification_log';

    protected static function newFactory(): NotificationLogEntryFactory
    {
        return NotificationLogEntryFactory::new();
    }

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('A notification log entry');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('A notification log entry');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => NotificationChannel::class,
            'status' => DeliveryStatus::class,
            'edition_id' => 'integer',
            'recipient_id' => 'integer',
            'subject_id' => 'integer',
            'attempts' => 'integer',
            'created_at' => 'immutable_datetime',
        ];
    }
}
