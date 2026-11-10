<?php

declare(strict_types=1);

namespace App\Features\Events\Tests\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use stdClass;

final class EventsTestSupport
{
    private static int $versionNumber = 0;

    public static function edition(
        EditionKind $kind = EditionKind::Rehearsal,
        EditionStatus $status = EditionStatus::Draft,
        string $name = 'Test edition',
    ): EditionData {
        $id = DB::table('editions')->insertGetId([
            'name' => $name,
            'year' => 2026,
            'starts_on' => '2026-12-14',
            'ends_on' => '2026-12-18',
            'status' => $status->value,
            'kind' => $kind->value,
            'release_delay_minutes' => 120,
        ]);

        return new EditionData(
            id: $id,
            name: $name,
            year: 2026,
            startsOn: CarbonImmutable::parse('2026-12-14'),
            endsOn: CarbonImmutable::parse('2026-12-18'),
            status: $status,
            kind: $kind,
            releaseDelayMinutes: 120,
        );
    }

    public static function useEdition(EditionData $current, EditionData ...$others): FakeCurrentEdition
    {
        $fake = new FakeCurrentEdition(array_values([$current, ...$others]), $current->id);

        app()->instance(CurrentEdition::class, $fake);

        return $fake;
    }

    public static function actor(Role $role): ActorData
    {
        return self::user($role)->toActorData();
    }

    public static function user(Role $role): Authenticatable&Actor
    {
        $factory = UserFactory::new();

        return match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };
    }

    public static function freezeClock(string $at = '2026-12-14 04:00:00'): CarbonImmutable
    {
        $now = CarbonImmutable::parse($at, 'UTC');

        app()->instance(Clock::class, new FrozenClock($now));

        return $now;
    }

    public static function resultVersion(int $eventId): int
    {
        if (! Schema::hasTable('result_versions')) {
            return 900000 + $eventId;
        }

        self::$versionNumber++;

        return DB::table('result_versions')->insertGetId([
            'event_id' => $eventId,
            'version_number' => self::$versionNumber,
            'state' => 'approved',
            'corrected' => false,
            'photos_expected' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * @return array<int, array{action: string, actor_type: string, actor_id: int|null, subject_type: string|null, subject_id: int|null, edition_id: int|null, before: array<string, mixed>|null, after: array<string, mixed>|null, reason: string|null}>
     */
    public static function audit(?string $action = null): array
    {
        $query = DB::table('audit_log')->orderBy('id');

        if ($action !== null) {
            $query->where('action', $action);
        }

        $rows = [];

        foreach ($query->get() as $row) {
            $rows[] = [
                'action' => self::text($row, 'action') ?? '',
                'actor_type' => self::text($row, 'actor_type') ?? '',
                'actor_id' => self::number($row, 'actor_id'),
                'subject_type' => self::text($row, 'subject_type'),
                'subject_id' => self::number($row, 'subject_id'),
                'edition_id' => self::number($row, 'edition_id'),
                'before' => self::decode(self::text($row, 'before')),
                'after' => self::decode(self::text($row, 'after')),
                'reason' => self::text($row, 'reason'),
            ];
        }

        return $rows;
    }

    private static function text(stdClass $row, string $column): ?string
    {
        $value = $row->{$column} ?? null;

        return is_string($value) ? $value : null;
    }

    private static function number(stdClass $row, string $column): ?int
    {
        $value = $row->{$column} ?? null;

        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function decode(?string $json): ?array
    {
        if ($json === null) {
            return null;
        }

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($decoded)) {
            return null;
        }

        $values = [];

        foreach ($decoded as $key => $value) {
            $values[(string) $key] = $value;
        }

        return $values;
    }
}
