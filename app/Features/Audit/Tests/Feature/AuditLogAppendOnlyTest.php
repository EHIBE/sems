<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Audit\Tests\Support\AuditEntries;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function recordOneAuditRow(): void
{
    app(AuditRecorder::class)->execute(new AuditEntryData(
        action: AuditAction::ResultApproved,
        actor: new ActorData(ActorKind::User, 12, Role::Tabulator, 'Maria Santos'),
        subject: AuditSubject::ResultVersion,
        subjectId: 41,
        editionId: AuditEntries::editionId(),
    ));
}

it('accepts an insert and refuses an update of an audit row', function (): void {
    recordOneAuditRow();

    expect(AuditLogEntry::query()->count())->toBe(1);
    expect(fn () => DB::table('audit_log')->update(['reason' => 'tampered']))->toThrow(QueryException::class, 'audit_log is append only');
    expect(DB::table('audit_log')->whereNotNull('reason')->count())->toBe(0);
});

it('refuses a delete of an audit row', function (): void {
    recordOneAuditRow();

    expect(fn () => DB::table('audit_log')->delete())->toThrow(QueryException::class, 'audit_log is append only');
    expect(AuditLogEntry::query()->count())->toBe(1);
});
