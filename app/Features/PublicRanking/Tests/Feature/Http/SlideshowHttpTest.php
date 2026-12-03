<?php

declare(strict_types=1);

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Slide;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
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
