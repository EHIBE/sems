<?php

declare(strict_types=1);

use App\Features\PublicRanking\Api\Controllers\RankingPageController;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;
use function Pest\Laravel\withoutVite;

beforeEach(function (): void {
    withoutVite();
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('renders the ranking page without data before the first release', function (): void {
    SnapshotPath::fresh();

    get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Ranking')
            ->where('snapshot', null)
            ->where('release_delay_minutes', null));
});

it('hands the page the release delay of the released edition', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal(45));

    get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('release_delay_minutes', 45));
});

it('hands the released document to the page', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    get(route('home'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Ranking')
            ->where('snapshot.version', 1)
            ->where('snapshot.final', false)
            ->where('snapshot.edition.year', 2026)
            ->where('snapshot.standings.0.team.code', 'BC')
            ->where('snapshot.standings.0.team.squad_name', 'Red Lions')
            ->where('snapshot.standings.0.rank', 1)
            ->where('snapshot.recent.0.event', 'Basketball')
            ->has('snapshot.standings', 5)
            ->has('snapshot.recent', 1));
});

it('hands the page the points history of each Manila release day, summed from the released results', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('snapshot.history', 1)
            ->where('snapshot.history.0.day', '2026-12-14')
            ->where('snapshot.history.0.points.0.code', 'BC')
            ->where('snapshot.history.0.points.0.points', fn (mixed $points): bool => is_numeric($points) && (float) $points > 0.0));
});

it('shares no user and sets no cookie', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $response = get(route('home'));

    $response->assertOk();
    $response->assertHeaderMissing('Set-Cookie');
    $response->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
        ->component('Ranking')
        ->where('name', config('app.name'))
        ->missing('auth')
        ->missing('user'));
});

it('puts only allow listed keys in the props of the page', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    get(route('home'))->assertInertia(function (AssertableInertia $page): AssertableInertia {
        $props = $page->toArray()['props'] ?? null;
        $snapshot = is_array($props) ? ($props['snapshot'] ?? null) : null;

        expect(is_array($snapshot) ? PayloadKeys::violations($snapshot) : ['the snapshot prop is not an array'])->toBe([]);

        return $page;
    });
});

it('hands the public branding to the page and nothing else about the organisation', function (): void {
    SnapshotPath::fresh();

    get(route('home'))->assertInertia(function (AssertableInertia $page): AssertableInertia {
        $page->where('branding.public.title', 'NDDU Intramurals')
            ->where('branding.organisation.name', 'Notre Dame of Dadiangas University')
            ->where('branding.panels.tabulator.label', 'COA')
            ->where('branding.panels.organizer.name', 'Supreme Student Government');

        $props = $page->toArray()['props'] ?? null;
        $branding = is_array($props) ? ($props['branding'] ?? null) : null;

        expect(is_array($branding) ? array_keys($branding) : null)->toBe(['organisation', 'public', 'panels', 'roles']);
        expect(is_array($branding) && is_array($branding['organisation']) ? array_keys($branding['organisation']) : null)->toBe(['name', 'short_name', 'location', 'logo_url']);
        expect(is_array($branding) && is_array($branding['public']) ? array_keys($branding['public']) : null)->toBe(['title', 'logo_url']);
        expect(is_array($branding) && is_array($branding['panels']) ? array_keys($branding['panels']) : null)->toBe(['admin', 'organizer', 'tabulator', 'publication']);

        return $page;
    });
});

it('can be cached by the proxy for a short time', function (): void {
    SnapshotPath::fresh();

    $cache = get(route('home'))->headers->get('Cache-Control');

    expect($cache)->toContain('public');
    expect($cache)->toContain('max-age=15');
    expect($cache)->toContain('stale-while-revalidate=60');
});

it('is served by the ranking controller on a route that starts no session', function (): void {
    $route = Route::getRoutes()->match(Request::create('/', 'GET'));
    $middleware = Route::gatherRouteMiddleware($route);

    expect($route->getActionName())->toBe(RankingPageController::class);

    foreach ([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class] as $excluded) {
        expect($middleware)->not->toContain($excluded);
    }
});

it('shows the final snapshot of a closed edition with the final flag', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();

    get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('snapshot.final', true)
            ->where('snapshot.version', 2));
});

it('shows the empty state for a new active edition rather than the final page of an older one', function (): void {
    SnapshotPath::fresh();
    $old = EditionFactory::new()->real()->closed()->createOne();
    PublishedSnapshotFactory::new()->forEdition($old->id)->versioned(5, true)->createOne();
    EditionFactory::new()->real()->active()->createOne(['year' => 2027]);

    get(route('home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('snapshot', null));
});

it('shows the newest closed edition when no edition is active', function (): void {
    SnapshotPath::fresh();
    $older = EditionFactory::new()->real()->closed()->createOne(['year' => 2025]);
    $newer = EditionFactory::new()->real()->closed()->createOne(['year' => 2026]);
    PublishedSnapshotFactory::new()->forEdition($older->id)->versioned(7, true)->createOne();
    PublishedSnapshotFactory::new()->forEdition($newer->id)->versioned(3, true)->createOne();

    get(route('home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('snapshot.version', 3));
});

it('never shows a snapshot of a rehearsal edition', function (): void {
    SnapshotPath::fresh();
    $edition = EditionFactory::new()->rehearsal()->active()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();

    get(route('home'))->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('snapshot', null));
});
