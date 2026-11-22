<?php

declare(strict_types=1);

namespace App\Features\Audit\Models;

use App\Features\Audit\Models\Traits\Infolists\AuditLogEntryInfolistTrait;
use App\Features\Audit\Models\Traits\Tables\AuditLogEntryTableTrait;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int|null $edition_id
 * @property CarbonImmutable $occurred_at
 * @property ActorKind $actor_type
 * @property int|null $actor_id
 * @property int|null $impersonator_id
 * @property AuditAction $action
 * @property AuditSubject|null $subject_type
 * @property int|null $subject_id
 * @property array<array-key, mixed>|null $before
 * @property array<array-key, mixed>|null $after
 * @property string|null $reason
 * @property string|null $ip
 * @property string|null $user_agent
 *
 * @mixin \Eloquent
 */
#[Fillable([
    'edition_id',
    'occurred_at',
    'actor_type',
    'actor_id',
    'impersonator_id',
    'action',
    'subject_type',
    'subject_id',
    'before',
    'after',
    'reason',
    'ip',
    'user_agent',
])]
final class AuditLogEntry extends Model
{
    use AuditLogEntryInfolistTrait;
    use AuditLogEntryTableTrait;

    public $timestamps = false;

    protected $table = 'audit_log';

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw ImmutableRecordException::for('The audit log');
        });

        self::deleting(static function (): never {
            throw ImmutableRecordException::for('The audit log');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'actor_type' => ActorKind::class,
            'action' => AuditAction::class,
            'subject_type' => AuditSubject::class,
            'before' => 'array',
            'after' => 'array',
        ];
    }
}
