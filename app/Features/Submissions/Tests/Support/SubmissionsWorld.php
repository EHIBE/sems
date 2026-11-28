<?php

declare(strict_types=1);

namespace App\Features\Submissions\Tests\Support;

use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Support\Facades\DB;

final class SubmissionsWorld
{
    private const array CODES = ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS', 'XA', 'XB', 'XC'];

    public static function activeEdition(): int
    {
        $existing = DB::table('editions')->where('kind', 'real')->where('status', 'active')->value('id');

        return is_numeric($existing) ? (int) $existing : EditionFactory::new()->real()->active()->createOne()->id;
    }

    public static function rehearsalEdition(): int
    {
        return EditionFactory::new()->rehearsal()->draft()->createOne()->id;
    }

    public static function freezeClock(string $at = '2026-12-14 06:00:00'): FrozenClock
    {
        $clock = new FrozenClock(CarbonImmutable::parse($at, 'UTC'));

        app()->instance(Clock::class, $clock);

        return $clock;
    }

    public static function event(?int $editionId = null, int $entries = 3, bool $judged = false, bool $scored = true, bool $locked = false): EventFixture
    {
        $editionId ??= self::activeEdition();

        $factory = EventFactory::new()->forEdition($editionId);
        $factory = $judged ? $factory->judged() : $factory;
        $factory = $scored ? $factory : $factory->unscored();
        $factory = $locked ? $factory->locked() : $factory;

        $eventId = $factory->createOne()->id;
        $entryIds = [];
        $codes = [];

        foreach (array_slice(self::CODES, 0, $entries) as $code) {
            $entryId = EventEntryFactory::new()->forEvent($eventId)->forTeam(self::team($code))->createOne()->id;
            $entryIds[] = $entryId;
            $codes[$entryId] = $code;
        }

        return new EventFixture($eventId, $editionId, $entryIds, $codes);
    }

    public static function round(int $eventId, bool $judged = false, int $sequence = 1): int
    {
        $factory = RoundFactory::new()->forEvent($eventId)->inSequence($sequence);

        return ($judged ? $factory->judged() : $factory->informational())->createOne()->id;
    }

    public static function volunteer(?int $eventId = null, bool $primary = false): ActorData
    {
        $volunteer = UserFactory::new()->volunteer()->createOne();

        if ($eventId !== null) {
            self::assign($eventId, $volunteer->id, $primary);
        }

        return $volunteer->toActorData();
    }

    public static function assign(int $eventId, int $userId, bool $primary = false, ?int $roundId = null): void
    {
        $factory = VolunteerAssignmentFactory::new()->forEvent($eventId)->forVolunteer($userId);
        $factory = $roundId === null ? $factory : $factory->forRound($roundId);

        ($primary ? $factory->primary() : $factory)->createOne();
    }

    public static function user(Role $role): ActorData
    {
        $factory = UserFactory::new();

        $user = match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };

        return $user->toActorData();
    }

    private static function team(string $code): int
    {
        $existing = DB::table('teams')->where('code', $code)->value('id');

        if (is_int($existing)) {
            return $existing;
        }

        return TeamFactory::new()->createOne(['code' => $code, 'squad_name' => $code.' team'])->id;
    }
}
