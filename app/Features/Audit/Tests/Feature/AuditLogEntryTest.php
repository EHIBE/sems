<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Carbon\CarbonImmutable;

it('reads the stored columns back as typed values', function (): void {
    AuditEntries::create([
        'actor_type' => ActorKind::Judge,
        'action' => AuditAction::JudgeLocked,
        'subject_type' => AuditSubject::Round,
        'before' => ['locked' => false],
        'after' => ['locked' => true],
    ]);

    $entry = AuditLogEntry::query()->sole();

    expect($entry->actor_type)->toBe(ActorKind::Judge)
        ->and($entry->action)->toBe(AuditAction::JudgeLocked)
        ->and($entry->subject_type)->toBe(AuditSubject::Round)
        ->and($entry->before)->toBe(['locked' => false])
        ->and($entry->after)->toBe(['locked' => true])
        ->and($entry->occurred_at)->toBeInstanceOf(CarbonImmutable::class);
});

it('refuses to change a stored entry and leaves the row as it was', function (): void {
    $entry = AuditEntries::create(['reason' => 'Original reason']);

    $entry->reason = 'Rewritten reason';

    expect(fn () => $entry->save())->toThrow(ImmutableRecordException::class)
        ->and(AuditLogEntry::query()->sole()->reason)->toBe('Original reason');
});

it('refuses to update a stored entry through the model helpers', function (): void {
    $entry = AuditEntries::create(['reason' => 'Original reason']);

    expect(fn () => $entry->update(['reason' => 'Rewritten reason']))->toThrow(ImmutableRecordException::class)
        ->and(AuditLogEntry::query()->sole()->reason)->toBe('Original reason');
});

it('refuses to delete a stored entry and keeps the row', function (): void {
    $entry = AuditEntries::create();

    expect(fn () => $entry->delete())->toThrow(ImmutableRecordException::class)
        ->and(AuditLogEntry::query()->count())->toBe(1);
});
