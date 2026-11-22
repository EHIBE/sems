<?php

declare(strict_types=1);

namespace App\Features\Audit\Tests\Support;

use App\Features\Audit\Actions\RecordAuditAction;
use App\Features\Audit\Models\AuditLogEntry;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorKind;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AuditEntries
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function create(array $attributes = []): AuditLogEntry
    {
        return AuditLogEntry::query()->create([
            'edition_id' => null,
            'occurred_at' => CarbonImmutable::parse('2026-12-11 02:00:00', 'UTC'),
            'actor_type' => ActorKind::User,
            'actor_id' => 1,
            'action' => AuditAction::ResultApproved,
            'subject_type' => AuditSubject::ResultVersion,
            'subject_id' => 1,
            'before' => null,
            'after' => null,
            'reason' => null,
            'ip' => '203.0.113.7',
            'user_agent' => 'PestBrowser/1.0',
            ...$attributes,
        ]);
    }

    public static function editionId(string $name = 'Closed test edition'): int
    {
        return DB::table('editions')->insertGetId([
            'name' => $name,
            'year' => 2026,
            'starts_on' => '2026-12-11',
            'ends_on' => '2026-12-14',
            'status' => 'closed',
            'kind' => 'real',
            'release_delay_minutes' => 120,
            'created_at' => '2026-10-10 00:00:00',
            'updated_at' => '2026-10-10 00:00:00',
        ]);
    }

    public static function recorder(Clock $clock, string $ip = '203.0.113.7', string $userAgent = 'PestBrowser/1.0', ?int $impersonatorId = null): RecordAuditAction
    {
        return new RecordAuditAction(
            Request::create('/tabulator/results', 'POST', server: ['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => $userAgent]),
            $clock,
            new FixedImpersonationContext($impersonatorId),
        );
    }

    public static function userId(string $username): int
    {
        return DB::table('users')->insertGetId([
            'name' => ucfirst($username),
            'username' => $username,
            'password' => 'not-a-real-hash',
            'role' => 'tabulator',
            'created_at' => '2026-10-10 00:00:00',
            'updated_at' => '2026-10-10 00:00:00',
        ]);
    }

    public static function recorderWithoutRequestDetails(Clock $clock): RecordAuditAction
    {
        $request = Request::create('/');
        $request->server->remove('REMOTE_ADDR');
        $request->headers->remove('User-Agent');

        return new RecordAuditAction($request, $clock, new FixedImpersonationContext);
    }
}
