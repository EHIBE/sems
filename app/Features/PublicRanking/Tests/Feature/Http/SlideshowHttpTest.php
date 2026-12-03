<?php

declare(strict_types=1);

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\get;
use function Pest\Laravel\withoutVite;

beforeEach(function (): void {
    withoutVite();
    Storage::fake(SlideData::DISK);
    SnapshotPath::fresh();
});

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

/**
 * @return array<array-key, mixed>
 */
function slideshowProp(): array
{
    $slides = null;

    get(route('home'))->assertOk()->assertInertia(function (AssertableInertia $page) use (&$slides): AssertableInertia {
        $props = $page->toArray()['props'] ?? null;
        $slides = is_array($props) ? ($props['slides'] ?? null) : null;

        return $page;
    });

    return is_array($slides) ? $slides : [];
}

it('hands the page the active slides in order with only the public fields', function (): void {
    $name = Str::random(40).'.webp';
    Slide::factory()->create(['image_path' => 'slides/'.$name, 'image_alt' => 'Bookstore sale', 'duration_seconds' => 12, 'position' => 0]);
    Slide::factory()->inactive()->create(['image_alt' => 'A draft advertisement']);
    Slide::query()->where('kind', SlideKind::Credits)->update(['is_active' => false]);
    Slide::query()->where('kind', SlideKind::Standings)->update(['duration_seconds' => 40]);

    expect(slideshowProp())->toBe([
        ['kind' => 'image', 'image_url' => route(SlideData::IMAGE_ROUTE, ['file' => $name]), 'image_alt' => 'Bookstore sale', 'duration_ms' => 12000],
        ['kind' => 'standings', 'image_url' => null, 'image_alt' => null, 'duration_ms' => 40000],
        ['kind' => 'latest_results', 'image_url' => null, 'image_alt' => null, 'duration_ms' => 15000],
        ['kind' => 'sems_intro', 'image_url' => null, 'image_alt' => null, 'duration_ms' => 10000],
        ['kind' => 'partners', 'image_url' => null, 'image_alt' => null, 'duration_ms' => 10000],
        ['kind' => 'upcoming_events', 'image_url' => null, 'image_alt' => null, 'duration_ms' => 15000],
    ]);
});

it('reads the slides in one query', function (): void {
    Slide::factory()->count(3)->create();
    DB::enableQueryLog();

    slideshowProp();

    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'public_slides'))->count())->toBe(1);
});

it('serves a stored slide image with its type, nosniff and a long cache, and sets no cookie', function (): void {
    $name = Str::random(40).'.png';
    Storage::disk(SlideData::DISK)->put('slides/'.$name, 'png-bytes');
    Slide::factory()->create(['image_path' => 'slides/'.$name]);

    get(route(SlideData::IMAGE_ROUTE, ['file' => $name]))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Cache-Control', 'max-age=300, public')
        ->assertHeaderMissing('Set-Cookie');
});

it('answers 404 for the image of a slide that is turned off or deleted', function (): void {
    $name = Str::random(40).'.png';
    Storage::disk(SlideData::DISK)->put('slides/'.$name, 'png-bytes');
    $slide = Slide::factory()->inactive()->create(['image_path' => 'slides/'.$name]);

    get(route(SlideData::IMAGE_ROUTE, ['file' => $name]))->assertNotFound();

    $slide->delete();

    get(route(SlideData::IMAGE_ROUTE, ['file' => $name]))->assertNotFound();
});

it('answers 404 for a missing file or a name that is not a stored slide name', function (string $path): void {
    get($path)->assertNotFound();
})->with([
    'a missing file' => ['/slides/'.str_repeat('a', 40).'.png'],
    'path traversal' => ['/slides/..%2F..%2F.env'],
    'an svg' => ['/slides/'.str_repeat('a', 40).'.svg'],
    'a short name' => ['/slides/logo.png'],
]);

/**
 * @return array<array-key, mixed>
 */
function upcomingProp(): array
{
    $upcoming = null;

    get(route('home'))->assertOk()->assertInertia(function (AssertableInertia $page) use (&$upcoming): AssertableInertia {
        return $page->missing('upcoming')->reloadOnly(['slides', 'upcoming'], function (AssertableInertia $reload) use (&$upcoming): void {
            $props = $reload->toArray()['props'] ?? null;
            $upcoming = is_array($props) ? ($props['upcoming'] ?? null) : null;
        });
    });

    return is_array($upcoming) ? $upcoming : [];
}

function scheduleForUpcoming(string $eventName = 'Basketball <b>Finals</b>'): void
{
    $edition = EditionFactory::new()->real()->active()->createOne();
    $event = EventFactory::new()->forEdition($edition->id)->inCategory(CategoryFactory::new()->createOne()->id)->createOne(['name' => $eventName]);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Court 1']);

    EventSessionFactory::new()->forEvent($event->id)->atVenue($venue->id)->startingAt('2026-12-14 06:00:00', '2026-12-14 07:00:00')->createOne();
    EventSessionFactory::new()->forEvent($event->id)->atVenue($venue->id)->labelled('Game 2')->startingAt('2026-12-14 07:30:00', '2026-12-14 09:00:00')->createOne();
    EventSessionFactory::new()->forEvent($event->id)->labelled('Game 3')->startingAt('2026-12-14 10:00:00', '2026-12-14 11:00:00')->createOne();
}

it('leaves the upcoming sessions out of a normal page load and sends them on the slideshow reload', function (): void {
    FrozenClock::at('2026-12-14 08:00:00');
    scheduleForUpcoming();

    expect(upcomingProp())->toBe([
        ['event' => 'Basketball <b>Finals</b>', 'label' => 'Game 2', 'starts_at' => '2026-12-14T07:30:00+00:00', 'ends_at' => '2026-12-14T09:00:00+00:00', 'venue' => 'Covered Court 1', 'open_to_public' => true],
        ['event' => 'Basketball <b>Finals</b>', 'label' => 'Game 3', 'starts_at' => '2026-12-14T10:00:00+00:00', 'ends_at' => '2026-12-14T11:00:00+00:00', 'venue' => null, 'open_to_public' => true],
    ]);
});

it('sends an empty list when every session has ended or there is no public edition', function (): void {
    FrozenClock::at('2026-12-14 12:00:00');

    expect(upcomingProp())->toBe([]);

    scheduleForUpcoming();

    expect(upcomingProp())->toBe([]);
});

it('reads no schedule on a normal page load', function (): void {
    FrozenClock::at('2026-12-14 08:00:00');
    scheduleForUpcoming();
    DB::enableQueryLog();

    get(route('home'))->assertOk();

    expect(collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'event_sessions'))->count())->toBe(0);
});
