<?php

declare(strict_types=1);

use App\Features\Directory\Models\Team;
use App\Features\PublicRanking\Actions\RepublishSnapshotAction;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Features\PublicRanking\Support\RefreshAfterDirectoryChange;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Shared\Authorization\ActorData;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

/**
 * @param  array<string, mixed>  $payload
 * @return array<string, mixed>
 */
function withoutTeamDetails(array $payload): array
{
    unset($payload['version'], $payload['generated_at']);

    $standings = is_array($payload['standings'] ?? null) ? $payload['standings'] : [];

    foreach (array_keys($standings) as $index) {
        $line = is_array($standings[$index]) ? $standings[$index] : [];
        unset($line['team']);
        $standings[$index] = $line;
    }

    $payload['standings'] = $standings;

    return $payload;
}

/**
 * @param  array<string, mixed>  $payload
 * @return array<array-key, mixed>
 */
function teamLine(array $payload, int $rank): array
{
    $line = data_get($payload, 'standings.'.($rank - 1).'.team');

    if (! is_array($line)) {
        return [];
    }

    if (is_array($line['colors'] ?? null)) {
        $colors = $line['colors'];
        ksort($colors);
        $line['colors'] = $colors;
    }

    ksort($line);

    return $line;
}

/**
 * @return array<string, mixed>
 */
function lastReleaseRun(): array
{
    $rows = AuditRows::all('release.run');

    return $rows === [] ? [] : $rows[array_key_last($rows)];
}

function computeStandingsOf(PublicRankingWorld $world): void
{
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
}

it('republishes the public snapshot with the saved team colours and the same results', function (): void {
    $path = SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $before = Releases::latestPayload();
    $releasedRows = StandingSnapshot::query()->where('view', StandingView::Released)->count();
    $clock->advanceSeconds(300);
    Event::fake([ReleaseCompleted::class]);

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    $after = Releases::latestPayload();

    expect($after['version'])->toBe(2)
        ->and($after['generated_at'])->toBe('2026-12-14T16:05:00+08:00')
        ->and(teamLine($after, 5))->toBe([
            'code' => 'CHS',
            'colors' => ['fill' => '#1D4ED8', 'outline' => null, 'text' => '#FFFFFF'],
            'logo' => null,
            'name' => 'College of Health Sciences',
            'squad_name' => 'White Wolves',
        ])
        ->and(teamLine($after, 1))->toBe(teamLine($before, 1))
        ->and(withoutTeamDetails($after))->toBe(withoutTeamDetails($before))
        ->and(Releases::fileDocument($path))->toEqual($after)
        ->and(StandingSnapshot::query()->where('view', StandingView::Released)->count())->toBe($releasedRows);

    expect(lastReleaseRun())->toMatchArray([
        'actor_type' => 'system',
        'edition_id' => $world->editionId,
        'before' => ['version' => 1],
        'reason' => RefreshAfterDirectoryChange::TEAM_REASON,
    ])
        ->and(data_get(lastReleaseRun(), 'after.versions_released'))->toBe(0);

    Event::assertNotDispatched(ReleaseCompleted::class);
});

it('publishes the logo of each team that has one and none for the others', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Team::query()->where('code', 'CHS')->update(['logo_path' => 'images/teams/chs.webp']);

    Releases::afterReleasing($world);

    expect(data_get(teamLine(Releases::latestPayload(), 5), 'logo'))->toBe('/images/teams/chs.webp')
        ->and(data_get(teamLine(Releases::latestPayload(), 1), 'logo'))->toBeNull();
});

it('never publishes a result whose release time has not come', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $pending = $world->approve($world->event('Volleyball'), ['CHS', 'SHS', 'CEAS', 'CEAT', 'BC'], FixtureStandings::at('2026-12-14 09:00:00'));
    computeStandingsOf($world);
    $before = Releases::latestPayload();

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    $after = Releases::latestPayload();

    expect($after['version'])->toBe(2)
        ->and(data_get($after, 'recent.*.event'))->toBe(['Basketball'])
        ->and(data_get($after, 'standings.*.points'))->toEqual(data_get($before, 'standings.*.points'))
        ->and(resolve(ResultVersions::class)->find($pending)?->publishedAt)->toBeNull();
});

it('carries a new team code into the event ranks and a new category name into the recent results', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);

    $world->saveTeam('CHS', 'HS', '#FFFFFF', '#000000', '#6B7280');
    $world->renameCategory('Athletics');

    $after = Releases::latestPayload();

    expect($after['version'])->toBe(3)
        ->and(data_get($after, 'standings.*.team.code'))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'HS'])
        ->and(data_get($after, 'recent.0.ranks.*.code'))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'HS'])
        ->and(data_get($after, 'recent.0.category'))->toBe('Athletics')
        ->and(lastReleaseRun()['reason'] ?? null)->toBe(RefreshAfterDirectoryChange::CATEGORY_REASON);
});

it('serves the republished snapshot on the board and the public API with a new ETag', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $boardTag = get(route('board.standings'))->headers->get('ETag');
    $apiTag = getJson(route('api.public.standings'))->headers->get('ETag');

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    $board = get(route('board.standings'));
    $api = getJson(route('api.public.standings'));

    expect($board->headers->get('ETag'))->toMatch('/^"v2-[0-9a-f]{12}"$/')
        ->and($boardTag)->toMatch('/^"v1-[0-9a-f]{12}"$/')
        ->and($api->headers->get('ETag'))->toMatch('/^"v2-[0-9a-f]{12}"$/')
        ->and($apiTag)->toMatch('/^"v1-[0-9a-f]{12}"$/')
        ->and(data_get(Releases::decode($board->getContent()), 'standings.4.team.colors.fill'))->toBe('#1D4ED8')
        ->and($api->json('standings.4.team.colors.fill'))->toBe('#1D4ED8');
});

it('never publishes a rehearsal edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeRehearsal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 07:59:00'));
    computeStandingsOf($world);

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    expect(Releases::snapshotCount())->toBe(0)
        ->and(is_file($path))->toBeFalse();
});

it('leaves the final snapshot of a closed edition alone', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();
    $final = Releases::latestPayload();

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    expect($final['final'])->toBeTrue()
        ->and(Releases::snapshotCount())->toBe(2)
        ->and(Releases::latestPayload())->toBe($final)
        ->and(Releases::fileDocument($path))->toEqual($final);
});

it('does nothing before the first release of the edition', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    $world->approve($world->event('Basketball'), ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 09:00:00'));
    computeStandingsOf($world);

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    expect(Releases::snapshotCount())->toBe(0)
        ->and(is_file($path))->toBeFalse()
        ->and(resolve(RepublishSnapshotAction::class)->execute(ActorData::system(), RefreshAfterDirectoryChange::TEAM_REASON)->outcome)->toBe(ReleaseOutcome::Idle);
});

it('lets only the system republish and audits a refused attempt', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);

    $attempt = fn (): mixed => resolve(RepublishSnapshotAction::class)->execute(Releases::staff('organizer'), RefreshAfterDirectoryChange::TEAM_REASON);

    expect($attempt)->toThrow(ForbiddenException::class)
        ->and(Releases::snapshotCount())->toBe(1)
        ->and(AuditRows::all('auth.denied')[0]['reason'] ?? null)->toBe('publicranking.release');
});

it('keeps the saved colours when the file cannot be written and repairs the file at the next release run', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::failingFile();
    Exceptions::fake();

    $world->saveTeam('CHS', 'CHS', '#1D4ED8', '#FFFFFF', null);

    Exceptions::assertReported(SnapshotWriteException::class);
    expect(Releases::latestPayload()['version'])->toBe(2)
        ->and(Releases::fileDocument($path)['version'] ?? null)->toBe(1);

    Releases::workingFile();
    $repair = Releases::run();

    expect($repair->outcome)->toBe(ReleaseOutcome::Rewritten)
        ->and(Releases::fileDocument($path))->toEqual(Releases::latestPayload());
});
