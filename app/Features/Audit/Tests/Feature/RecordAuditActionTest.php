<?php

declare(strict_types=1);

use App\Features\Audit\Actions\RecordAuditAction;
use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Tests\Support\CanonicalJson;

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('resolves the audit recorder contract to the record audit action', function (): void {
    expect(app(AuditRecorder::class))->toBeInstanceOf(RecordAuditAction::class);
});

it('stores every field of the entry together with the request address and user agent', function (): void {
    $editionId = AuditEntries::editionId();
    $actor = new ActorData(ActorKind::User, 12, Role::Tabulator, 'Maria Santos');

    AuditEntries::recorder(app(Clock::class), '198.51.100.23', 'Mozilla/5.0 (Pest)')->execute(new AuditEntryData(
        action: AuditAction::ResultCorrected,
        actor: $actor,
        subject: AuditSubject::ResultVersion,
        subjectId: 41,
        editionId: $editionId,
        before: ['rank_1' => 'BC', 'rank_2' => 'CEAT'],
        after: ['rank_1' => 'CEAT', 'rank_2' => 'BC'],
        reason: 'The score sheet photo shows CEAT won the final.',
    ));

    $entry = AuditLogEntry::query()->sole();

    expect($entry->edition_id)->toBe($editionId)
        ->and($entry->actor_type)->toBe(ActorKind::User)
        ->and($entry->actor_id)->toBe(12)
        ->and($entry->action)->toBe(AuditAction::ResultCorrected)
        ->and($entry->subject_type)->toBe(AuditSubject::ResultVersion)
        ->and($entry->subject_id)->toBe(41)
        ->and(CanonicalJson::of($entry->before))->toBe(CanonicalJson::of(['rank_1' => 'BC', 'rank_2' => 'CEAT']))
        ->and(CanonicalJson::of($entry->after))->toBe(CanonicalJson::of(['rank_1' => 'CEAT', 'rank_2' => 'BC']))
        ->and($entry->reason)->toBe('The score sheet photo shows CEAT won the final.')
        ->and($entry->ip)->toBe('198.51.100.23')
        ->and($entry->user_agent)->toBe('Mozilla/5.0 (Pest)');
});

it('never stores the name of the actor', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: new ActorData(ActorKind::User, 12, Role::Tabulator, 'Maria Santos'),
    ));

    $stored = json_encode(DB::table('audit_log')->first(), JSON_THROW_ON_ERROR);

    expect($stored)->not->toContain('Maria Santos');
});

it('records a system action without an actor id and leaves the optional fields empty', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ReleaseRun,
        actor: ActorData::system(),
    ));

    $row = DB::table('audit_log')->sole();

    expect($row->actor_type)->toBe('system')
        ->and($row->actor_id)->toBeNull()
        ->and($row->edition_id)->toBeNull()
        ->and($row->subject_type)->toBeNull()
        ->and($row->subject_id)->toBeNull()
        ->and($row->before)->toBeNull()
        ->and($row->after)->toBeNull()
        ->and($row->reason)->toBeNull();
});

it('stores no address or user agent when the work does not come from a request', function (): void {
    AuditEntries::recorderWithoutRequestDetails(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ReleaseRun,
        actor: ActorData::system(),
    ));

    $entry = AuditLogEntry::query()->sole();

    expect($entry->ip)->toBeNull()
        ->and($entry->user_agent)->toBeNull();
});

it('cuts a user agent longer than the column to 512 characters', function (): void {
    AuditEntries::recorder(app(Clock::class), userAgent: str_repeat('a', 600))->execute(new AuditEntryData(
        action: AuditAction::AuthLoginFailed,
        actor: ActorData::system(),
    ));

    expect(AuditLogEntry::query()->sole()->user_agent)->toBe(str_repeat('a', 512));
});

it('stamps the entry with the time of the injected clock in UTC', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-11 02:15:30', 'UTC'));

    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ResultSubmitted,
        actor: ActorData::system(),
    ));

    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 00:00:00', 'UTC'));

    $entry = AuditLogEntry::query()->sole();

    expect(DB::table('audit_log')->value('occurred_at'))->toBe('2026-12-11 02:15:30')
        ->and($entry->occurred_at)->toBeInstanceOf(CarbonImmutable::class)
        ->and($entry->occurred_at->toIso8601String())->toBe('2026-12-11T02:15:30+00:00');
});

it('replaces the value of secret keys with a marker and keeps the other values', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::AccountPasswordReset,
        actor: ActorData::system(),
        before: ['username' => 'vic', 'password' => 'old-secret', 'PIN' => '1234', 'pin_hash' => 'hash', 'api_key' => 'k'],
        after: ['username' => 'vic', 'token' => 'abc', 'remember_token' => 'def', 'secret' => 'shh', 'must_change_password' => true],
    ));

    $entry = AuditLogEntry::query()->sole();

    expect(CanonicalJson::of($entry->before))->toBe(CanonicalJson::of([
        'username' => 'vic',
        'password' => '[redacted]',
        'PIN' => '[redacted]',
        'pin_hash' => '[redacted]',
        'api_key' => '[redacted]',
    ]))->and(CanonicalJson::of($entry->after))->toBe(CanonicalJson::of([
        'username' => 'vic',
        'token' => '[redacted]',
        'remember_token' => '[redacted]',
        'secret' => '[redacted]',
        'must_change_password' => true,
    ]));
});

it('redacts secret keys at every depth, including inside lists', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::JudgePinReset,
        actor: ActorData::system(),
        after: [
            'judge' => ['handle' => 'judge-3', 'credentials' => ['pin' => '4821', 'Token' => 'xyz']],
            'devices' => [['name' => 'phone', 'token' => 't1'], ['name' => 'tablet', 'pin_hash' => 'h2']],
            'password' => ['nested' => 'value'],
        ],
    ));

    expect(CanonicalJson::of(AuditLogEntry::query()->sole()->after))->toBe(CanonicalJson::of([
        'judge' => ['handle' => 'judge-3', 'credentials' => ['pin' => '[redacted]', 'Token' => '[redacted]']],
        'devices' => [['name' => 'phone', 'token' => '[redacted]'], ['name' => 'tablet', 'pin_hash' => '[redacted]']],
        'password' => '[redacted]',
    ]));
});

it('keeps every secret out of the stored row', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::JudgePinReset,
        actor: ActorData::system(),
        before: ['pin' => '4821'],
        after: ['nested' => ['password' => 'Correct-Horse-9', 'token' => '1|plain-text-token']],
    ));

    $stored = json_encode(DB::table('audit_log')->first(), JSON_THROW_ON_ERROR);

    expect($stored)->not->toContain('4821')
        ->and($stored)->not->toContain('Correct-Horse-9')
        ->and($stored)->not->toContain('plain-text-token');
});

it('writes the audit row inside the transaction of the change it describes', function (): void {
    $recorder = AuditEntries::recorder(app(Clock::class));

    DB::transaction(function () use ($recorder): void {
        $recorder->execute(new AuditEntryData(AuditAction::ResultApproved, ActorData::system(), AuditSubject::ResultVersion, 5));
    });

    expect(AuditLogEntry::query()->count())->toBe(1);
});

it('removes the audit row when the transaction of the change rolls back', function (): void {
    $recorder = AuditEntries::recorder(app(Clock::class));

    $failingChange = function () use ($recorder): void {
        DB::transaction(function () use ($recorder): void {
            $recorder->execute(new AuditEntryData(AuditAction::ResultApproved, ActorData::system(), AuditSubject::ResultVersion, 5));

            throw new RuntimeException('The change failed after the audit row was written.');
        });
    };

    expect($failingChange)->toThrow(RuntimeException::class)
        ->and(AuditLogEntry::query()->count())->toBe(0);
});

it('leaves the impersonator empty when nobody is impersonating', function (): void {
    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: new ActorData(ActorKind::User, AuditEntries::userId('maria'), Role::Tabulator, 'Maria Santos'),
    ));

    expect(AuditLogEntry::query()->sole()->impersonator_id)->toBeNull();
});

it('stamps the real impersonator on a row the impersonated user writes', function (): void {
    $impersonatorId = AuditEntries::userId('ehibe');
    $targetId = AuditEntries::userId('maria');

    AuditEntries::recorder(app(Clock::class), impersonatorId: $impersonatorId)->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: new ActorData(ActorKind::User, $targetId, Role::Tabulator, 'Maria Santos'),
    ));

    $entry = AuditLogEntry::query()->sole();

    expect($entry->actor_id)->toBe($targetId)
        ->and($entry->impersonator_id)->toBe($impersonatorId);
});

it('takes the impersonator the actor already carries', function (): void {
    $impersonatorId = AuditEntries::userId('ehibe');
    $targetId = AuditEntries::userId('maria');

    AuditEntries::recorder(app(Clock::class))->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: new ActorData(ActorKind::User, $targetId, Role::Tabulator, 'Maria Santos', $impersonatorId),
    ));

    expect(AuditLogEntry::query()->sole()->impersonator_id)->toBe($impersonatorId);
});

it('never stamps the impersonator on their own row or on a system row', function (ActorKind $kind): void {
    $impersonatorId = AuditEntries::userId('ehibe');
    $actor = $kind === ActorKind::User
        ? new ActorData(ActorKind::User, $impersonatorId, Role::SuperAdmin, 'Ehibe')
        : ActorData::system();

    AuditEntries::recorder(app(Clock::class), impersonatorId: $impersonatorId)->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: $actor,
    ));

    expect(AuditLogEntry::query()->sole()->impersonator_id)->toBeNull();
})->with([
    'own row' => [ActorKind::User],
    'system row' => [ActorKind::System],
]);
