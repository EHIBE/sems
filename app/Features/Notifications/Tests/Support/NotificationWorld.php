<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use App\Features\Judging\Contracts\JudgeSeats;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Authorization\TokenBearer;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Database\Factories\VolunteerAssignmentFactory;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;

final class NotificationWorld
{
    public static function edition(bool $rehearsal = false): int
    {
        $factory = EditionFactory::new()->active();

        return ($rehearsal ? $factory->rehearsal() : $factory->real())->createOne()->id;
    }

    public static function event(int $editionId, string $name = 'Basketball', string $category = 'Sports'): int
    {
        return EventFactory::new()
            ->forEdition($editionId)
            ->inCategory(self::categoryId($category))
            ->createOne(['name' => $name])
            ->id;
    }

    private static function categoryId(string $name): int
    {
        $existing = DB::table('categories')->where('name', $name)->value('id');

        if (is_numeric($existing)) {
            return (int) $existing;
        }

        return CategoryFactory::new()->createOne(['name' => $name])->id;
    }

    public static function entry(int $eventId, string $code): int
    {
        $team = TeamFactory::new()->createOne(['code' => $code]);

        return EventEntryFactory::new()->forEvent($eventId)->forTeam($team->id)->createOne()->id;
    }

    public static function user(Role $role): int
    {
        $factory = UserFactory::new();

        return match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne()->id,
            Role::Admin => $factory->admin()->createOne()->id,
            Role::Organizer => $factory->organizer()->createOne()->id,
            Role::Tabulator => $factory->tabulator()->createOne()->id,
            Role::Publication => $factory->publication()->createOne()->id,
            Role::Volunteer => $factory->volunteer()->createOne()->id,
        };
    }

    public static function actor(Role $role): Authenticatable&Actor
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

    /**
     * @param  list<string>  $abilities
     */
    public static function token(Role $role, array $abilities): IssuedToken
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

        return new IssuedToken($user->id, $user->createToken('test', $abilities)->plainTextToken);
    }

    public static function volunteerAssignedTo(int $eventId): int
    {
        $userId = self::user(Role::Volunteer);

        VolunteerAssignmentFactory::new()->forEvent($eventId)->forVolunteer($userId)->createOne();

        return $userId;
    }

    public static function inactiveVolunteerAssignedTo(int $eventId): int
    {
        $userId = UserFactory::new()->volunteer()->inactive()->createOne()->id;

        VolunteerAssignmentFactory::new()->forEvent($eventId)->forVolunteer($userId)->createOne();

        return $userId;
    }

    public static function judgeId(): int
    {
        return JudgeFactory::new()->createOne()->id;
    }

    public static function judgeWithToken(int $eventId): Actor&TokenBearer
    {
        $judge = JudgeFactory::new()->createOne();
        $token = $judge->createToken('judge', [TokenAbilities::judgeEvent($eventId)]);

        return $judge->withAccessToken($token->accessToken);
    }

    public static function judgeWithoutToken(): Actor&TokenBearer
    {
        return JudgeFactory::new()->createOne();
    }

    public static function freezeClock(string $at = '2026-12-14 06:00:00'): void
    {
        app()->instance(Clock::class, new FrozenClock(CarbonImmutable::parse($at, 'UTC')));
    }

    public static function flags(bool $reverb = true, bool $database = true): void
    {
        app()->instance(SettingsReader::class, new FixedFlags($reverb, $database));
    }

    public static function seats(FakeJudgeSeats $seats): void
    {
        app()->instance(JudgeSeats::class, $seats);
    }

    public static function recordBroadcasts(): RecordingBroadcaster
    {
        $recorder = new RecordingBroadcaster;

        config(['broadcasting.default' => 'recording', 'broadcasting.connections.recording' => ['driver' => 'recording']]);
        Broadcast::extend('recording', static fn (): RecordingBroadcaster => $recorder);

        return $recorder;
    }

    public static function failBroadcasts(string $message): ThrowingBroadcaster
    {
        $broadcaster = new ThrowingBroadcaster($message);

        config(['broadcasting.default' => 'throwing', 'broadcasting.connections.throwing' => ['driver' => 'throwing']]);
        Broadcast::extend('throwing', static fn (): ThrowingBroadcaster => $broadcaster);

        return $broadcaster;
    }
}
