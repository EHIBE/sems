<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\HideStandingsOnScheduleAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\Actions\SaveCurtainScheduleAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\CurtainScheduleData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
use App\Features\PublicRanking\Models\CurtainSchedule;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Tests\Support\Artisans;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Contracts\DayPointsQuery;
use App\Features\Standings\DTOs\DayPointsData;
use App\Features\Standings\Enums\DayStatus;
use App\Shared\Authorization\ActorData;
use Tests\Support\Thrown;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function scheduleOf(bool $afterLastEvent = false, ?string $hideAt = null, ?string $followUrl = 'https://www.facebook.com/thevoicepublication'): CurtainScheduleData
{
    return new CurtainScheduleData($afterLastEvent, $hideAt, new CurtainData(CurtainMode::Curtain, 'Results tonight on our page', 'Follow the reveal', null, $followUrl));
}

function saveSchedule(ActorData $actor, CurtainScheduleData $schedule): bool
{
    return resolve(SaveCurtainScheduleAction::class)->execute($actor, $schedule);
}

function hideOnSchedule(ActorData $actor): bool
{
    return resolve(HideStandingsOnScheduleAction::class)->execute($actor);
}

function dayStatusToday(string $day, DayStatus $status): void
{
    app()->instance(DayPointsQuery::class, new readonly class($day, $status) implements DayPointsQuery
    {
        public function __construct(private string $day, private DayStatus $status) {}

        public function forEdition(int $editionId, ?string $day = null): DayPointsData
        {
            return new DayPointsData([], $this->day, $this->status, [], [], [], null, null, false);
        }
    });
}

describe('saving the schedule', function (): void {
    it('stores the organizer schedule once and audits the change', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        $organizer = Releases::staff('organizer');

        expect(saveSchedule($organizer, scheduleOf(hideAt: '18:00')))->toBeTrue()
            ->and(saveSchedule($organizer, scheduleOf(hideAt: '18:00')))->toBeFalse()
            ->and(CurtainSchedule::query()->sole()->hide_at)->toBe('18:00')
            ->and(AuditRows::all('standings.curtain_schedule_updated'))->toHaveCount(1)
            ->and(AuditRows::all('standings.curtain_schedule_updated')[0]['after'] ?? null)->toMatchArray(['hide_at' => '18:00', 'follow_url' => 'https://www.facebook.com/thevoicepublication']);
    });

    it('refuses every role but the organizer, and the system, and audits the refusal', function (string $who): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        $actor = $who === 'system' ? ActorData::system() : Releases::staff($who);

        Thrown::by(static fn (): bool => saveSchedule($actor, scheduleOf(hideAt: '18:00')), ForbiddenException::class);

        expect(CurtainSchedule::query()->count())->toBe(0)
            ->and(AuditRows::all('auth.denied')[0] ?? null)->toMatchArray(['subject_type' => 'curtain_schedule', 'reason' => 'publicranking.curtain']);
    })->with(['tabulator', 'publication', 'admin', 'volunteer', 'system']);

    it('refuses a follow link that is not an https link to the allowed Facebook hosts', function (string $url): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());

        Thrown::by(static fn (): bool => saveSchedule(Releases::staff('organizer'), scheduleOf(followUrl: $url)), InvalidCurtainException::class);

        expect(CurtainSchedule::query()->count())->toBe(0);
    })->with([
        'javascript' => 'javascript:alert(1)',
        'data' => 'data:text/html,hi',
        'http' => 'http://www.facebook.com/page',
        'other host' => 'https://facebook.com.evil.test/page',
        'user info' => 'https://user:pass@www.facebook.com/page',
        'port' => 'https://www.facebook.com:8443/page',
        'space' => 'https://www.facebook.com/a page',
        'too long' => 'https://www.facebook.com/'.str_repeat('a', 240),
    ]);

    it('refuses a daily hide time that is not a time of day', function (string $time): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());

        Thrown::by(static fn (): bool => saveSchedule(Releases::staff('organizer'), scheduleOf(hideAt: $time)), InvalidCurtainException::class);

        expect(CurtainSchedule::query()->count())->toBe(0);
    })->with(['24:00', '6:30', '18:60', '18:00:00', 'soon']);
});

describe('the scheduled hide', function (): void {
    it('hides once at the cutoff as the system with the saved curtain and link, and never twice that day', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        saveSchedule(Releases::staff('organizer'), scheduleOf(hideAt: '18:00'));

        FrozenClock::at('2026-12-14 09:59:00');
        $early = hideOnSchedule(ActorData::system());
        FrozenClock::at('2026-12-14 10:00:00');
        $due = hideOnSchedule(ActorData::system());
        $versions = Releases::snapshotCount();
        $again = hideOnSchedule(ActorData::system());

        expect($early)->toBeFalse()
            ->and($due)->toBeTrue()
            ->and($again)->toBeFalse()
            ->and(Releases::snapshotCount())->toBe($versions)
            ->and(Releases::latestPayload()['standings'])->toBe([])
            ->and(Releases::latestPayload()['curtain'] ?? null)->toMatchArray(['headline' => 'Results tonight on our page', 'follow_url' => 'https://www.facebook.com/thevoicepublication'])
            ->and(AuditRows::all('standings.hidden')[0] ?? null)->toMatchArray(['actor_type' => 'system'])
            ->and(CurtainSchedule::query()->sole()->last_hidden_on?->toDateString())->toBe('2026-12-14');
    });

    it('hides once the last scored event of the day is final', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        saveSchedule(Releases::staff('organizer'), scheduleOf(afterLastEvent: true));

        dayStatusToday('2026-12-14', DayStatus::Provisional);
        $provisional = hideOnSchedule(ActorData::system());
        dayStatusToday('2026-12-13', DayStatus::Final);
        $yesterday = hideOnSchedule(ActorData::system());
        dayStatusToday('2026-12-14', DayStatus::Final);
        $final = hideOnSchedule(ActorData::system());

        expect($provisional)->toBeFalse()
            ->and($yesterday)->toBeFalse()
            ->and($final)->toBeTrue()
            ->and(StandingsCurtain::query()->count())->toBe(1);
    });

    it('does nothing while the schedule is off', function (): void {
        FrozenClock::at('2026-12-14 12:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        saveSchedule(Releases::staff('organizer'), scheduleOf());
        dayStatusToday('2026-12-14', DayStatus::Final);

        expect(hideOnSchedule(ActorData::system()))->toBeFalse()
            ->and(StandingsCurtain::query()->count())->toBe(0);
    });

    it('leaves a curtain the organizer already raised alone and does not hide again after the organizer reveals', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        $organizer = Releases::staff('organizer');
        saveSchedule($organizer, scheduleOf(hideAt: '18:00'));
        resolve(HideStandingsAction::class)->execute($organizer, new CurtainData(CurtainMode::Anonymous, 'Hidden by hand'));
        $versions = Releases::snapshotCount();

        FrozenClock::at('2026-12-14 10:00:00');
        $whileUp = hideOnSchedule(ActorData::system());
        resolve(RevealStandingsAction::class)->execute($organizer);
        $afterReveal = hideOnSchedule(ActorData::system());

        expect($whileUp)->toBeFalse()
            ->and($afterReveal)->toBeFalse()
            ->and(Releases::snapshotCount())->toBe($versions + 1)
            ->and(StandingsCurtain::query()->count())->toBe(0);
    });

    it('hides again on the next day', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        $organizer = Releases::staff('organizer');
        saveSchedule($organizer, scheduleOf(hideAt: '18:00'));

        FrozenClock::at('2026-12-14 10:00:00');
        hideOnSchedule(ActorData::system());
        resolve(RevealStandingsAction::class)->execute($organizer);
        FrozenClock::at('2026-12-15 10:00:00');

        expect(hideOnSchedule(ActorData::system()))->toBeTrue();
    });

    it('never hides a rehearsal edition', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        $world = PublicRankingWorld::activeRehearsal();
        CurtainSchedule::factory()->forEdition($world->editionId)->createOne(['hide_at' => '00:00']);

        expect(hideOnSchedule(ActorData::system()))->toBeFalse()
            ->and(StandingsCurtain::query()->count())->toBe(0);
    });

    it('refuses a staff member and audits the refusal', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());

        Thrown::by(static fn (): bool => hideOnSchedule(Releases::staff('organizer')), ForbiddenException::class);

        expect(AuditRows::all('auth.denied')[0] ?? null)->toMatchArray(['subject_type' => 'standings_curtain', 'reason' => 'publicranking.curtain']);
    });

    it('runs from the release command before the release in the same tick', function (): void {
        FrozenClock::at('2026-12-14 08:00:00');
        Releases::afterReleasing(PublicRankingWorld::activeReal());
        saveSchedule(Releases::staff('organizer'), scheduleOf(hideAt: '16:00'));

        Artisans::run('sems:release-due')->expectsOutputToContain('Hid the public standings for the end of the day.')->assertSuccessful();

        expect(StandingsCurtain::query()->count())->toBe(1);
    });
});
