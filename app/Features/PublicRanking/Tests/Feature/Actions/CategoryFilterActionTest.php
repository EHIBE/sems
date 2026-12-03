<?php

declare(strict_types=1);

use App\Features\PublicRanking\Actions\HideStandingsAction;
use App\Features\PublicRanking\Actions\SaveCategoryFilterAction;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\ForbiddenException;
use App\Features\PublicRanking\Tests\Support\AuditRows;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use App\Features\Settings\Models\Setting;
use App\Shared\Authorization\ActorData;
use Database\Factories\UserFactory;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Thrown;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

function showCategoryFilter(bool $isShown = true, ?ActorData $actor = null): bool
{
    return resolve(SaveCategoryFilterAction::class)->execute($actor ?? Releases::staff('organizer'), $isShown);
}

function releasedSportsWorld(): PublicRankingWorld
{
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);

    return $world;
}

/**
 * @return list<array{code: string, points: float, rank: int, tied: bool}>
 */
function basketballSportsRows(): array
{
    return [
        ['code' => 'BC', 'points' => 10.0, 'rank' => 1, 'tied' => false],
        ['code' => 'CEAT', 'points' => 8.0, 'rank' => 2, 'tied' => false],
        ['code' => 'CEAS', 'points' => 6.0, 'rank' => 3, 'tied' => false],
        ['code' => 'SHS', 'points' => 4.0, 'rank' => 4, 'tied' => false],
        ['code' => 'CHS', 'points' => 2.0, 'rank' => 5, 'tied' => false],
    ];
}

it('carries no categories in the document, the file, both feeds or the page while the filter is off', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    expect(Releases::latestPayload())->not->toHaveKey('categories')
        ->and(Releases::fileDocument($path))->not->toHaveKey('categories')
        ->and(Releases::decode(get(route('board.standings'))->getContent()))->not->toHaveKey('categories')
        ->and(Releases::decode(getJson(route('api.public.standings'))->getContent()))->not->toHaveKey('categories');

    get('/')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->missing('snapshot.categories'));
});

it('republishes the released standings with the category views when the organizer shows the filter, changing no number', function (): void {
    $world = releasedSportsWorld();
    $before = Releases::latestPayload();

    expect(showCategoryFilter())->toBeTrue();

    $payload = Releases::latestPayload();
    $categories = [['name' => 'Sports', 'color' => data_get($payload, 'categories.0.color'), 'rows' => basketballSportsRows()]];

    expect($before['version'])->toBe(1)
        ->and($payload['version'])->toBe(2)
        ->and($payload['categories'] ?? null)->toEqual($categories)
        ->and($payload['standings'])->toBe($before['standings'])
        ->and($payload['recent'])->toBe($before['recent'])
        ->and($payload['schema_version'])->toBe(2)
        ->and(PayloadKeys::violations($payload))->toBe([])
        ->and(Releases::decode(get(route('board.standings'))->getContent())['categories'] ?? null)->toEqual($categories)
        ->and(Releases::decode(getJson(route('api.public.standings'))->getContent())['categories'] ?? null)->toEqual($categories);

    get('/')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('snapshot.categories.0.name', 'Sports'));

    $saved = AuditRows::all('settings.updated');
    $released = AuditRows::all('release.run');

    expect($saved)->toHaveCount(1)
        ->and($saved[0])->toMatchArray([
            'subject_type' => 'setting',
            'edition_id' => $world->editionId,
            'before' => ['key' => 'public.category_filter', 'value' => false],
            'after' => ['key' => 'public.category_filter', 'value' => true],
        ])
        ->and(end($released)['reason'] ?? null)->toBe(SaveCategoryFilterAction::REASON);
});

it('writes nothing and republishes nothing when the setting does not change', function (): void {
    releasedSportsWorld();
    showCategoryFilter();
    $snapshots = Releases::snapshotCount();

    expect(showCategoryFilter())->toBeFalse()
        ->and(Releases::snapshotCount())->toBe($snapshots)
        ->and(AuditRows::all('settings.updated'))->toHaveCount(1);
});

it('takes the categories away again when the organizer hides the filter', function (): void {
    releasedSportsWorld();
    showCategoryFilter();

    expect(showCategoryFilter(false))->toBeTrue()
        ->and(Releases::latestPayload())->not->toHaveKey('categories');
});

it('keeps an unreleased result out of every category number', function (): void {
    $world = releasedSportsWorld();
    $football = $world->event('Football');
    $world->approve($football, ['CHS', 'SHS', 'CEAS', 'CEAT', 'BC'], FixtureStandings::at('2026-12-14 10:00:00'));
    Releases::run();

    showCategoryFilter();

    expect(data_get(Releases::latestPayload(), 'categories.0.rows'))->toEqual(basketballSportsRows());
});

it('keeps the categories out behind the curtain and brings them back on the reveal', function (): void {
    releasedSportsWorld();
    showCategoryFilter();
    resolve(HideStandingsAction::class)->execute(Releases::staff('organizer'), new CurtainData(CurtainMode::Anonymous, 'Who leads?'));

    expect(Releases::latestPayload())->not->toHaveKey('categories');

    get('/')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->missing('snapshot.categories'));
});

it('refuses every role but the organizer and the system, with an audit row and nothing saved', function (string $role): void {
    releasedSportsWorld();
    $snapshots = Releases::snapshotCount();

    expect(Thrown::by(static fn (): bool => showCategoryFilter(actor: Releases::staff($role)), ForbiddenException::class))->toBeInstanceOf(ForbiddenException::class)
        ->and(Setting::query()->where('key', 'public.category_filter')->exists())->toBeFalse()
        ->and(Releases::snapshotCount())->toBe($snapshots)
        ->and(AuditRows::all('auth.denied'))->toHaveCount(1)
        ->and(AuditRows::all('auth.denied')[0]['reason'] ?? null)->toBe('publicranking.curtain');
})->with(['admin', 'tabulator', 'publication', 'volunteer']);

it('refuses the system actor, which never turns the filter on', function (): void {
    releasedSportsWorld();

    expect(Thrown::by(static fn (): bool => showCategoryFilter(actor: ActorData::system()), ForbiddenException::class))->toBeInstanceOf(ForbiddenException::class);
});

it('refuses when there is no public edition', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    PublicRankingWorld::activeRehearsal();

    expect(Thrown::by(static fn (): bool => showCategoryFilter(actor: UserFactory::new()->organizer()->createOne()->toActorData()), CurtainNotAllowedException::class))->toBeInstanceOf(CurtainNotAllowedException::class);
});
