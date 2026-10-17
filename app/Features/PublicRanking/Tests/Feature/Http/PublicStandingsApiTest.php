<?php

declare(strict_types=1);

use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\FrozenClock;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\PublicRanking\Tests\Support\PublicRankingWorld;
use App\Features\PublicRanking\Tests\Support\Releases;
use App\Features\PublicRanking\Tests\Support\SnapshotPath;
use Database\Factories\EditionFactory;
use Database\Factories\PublishedSnapshotFactory;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('is named and lives under the versioned api prefix', function (): void {
    expect(route('api.public.standings', absolute: false))->toBe('/api/v1/public/standings');
});

it('answers a problem document before the first release', function (): void {
    SnapshotPath::fresh();

    $response = getJson(route('api.public.standings'));

    $response->assertNotFound();
    $response->assertHeader('Content-Type', 'application/problem+json');
    $response->assertHeaderMissing('Set-Cookie');
    $response->assertJson([
        'status' => 404,
        'title' => 'Not found',
        'detail' => 'Standings will appear after the first verified result is released.',
    ]);
});

it('returns the released document from the database with its entity tag', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $response = getJson(route('api.public.standings'));
    $document = Releases::decode($response->getContent());

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/json');
    $response->assertHeaderMissing('Set-Cookie');

    expect($response->headers->get('ETag'))->toMatch('/^"v1-[0-9a-f]{12}"$/');
    expect($response->headers->get('Cache-Control'))->toContain('max-age=15');
    expect($document)->toEqual(Releases::latestPayload());
    expect(PayloadKeys::violations($document))->toBe([]);
});

it('answers from the database even when the file is missing', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    unlink($path);

    getJson(route('api.public.standings'))->assertOk()->assertJsonPath('version', 1);
});

it('answers 304 when the entity tag matches and the new document once it changed', function (): void {
    SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $etag = (string) getJson(route('api.public.standings'))->headers->get('ETag');

    $same = getJson(route('api.public.standings'), ['If-None-Match' => $etag]);

    $same->assertStatus(304);

    expect($same->getContent())->toBe('');

    $clock->advanceSeconds(600);
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:05:00'));
    Releases::run();

    $changed = getJson(route('api.public.standings'), ['If-None-Match' => $etag]);

    $changed->assertOk();
    $changed->assertJsonPath('version', 2);
});

it('shows the final flag of a closed edition', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    Releases::close($world->editionId);
    Releases::run();

    getJson(route('api.public.standings'))->assertOk()->assertJsonPath('final', true)->assertJsonPath('version', 2);
});

it('never shows a snapshot of a rehearsal edition', function (): void {
    SnapshotPath::fresh();
    $edition = EditionFactory::new()->rehearsal()->active()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();

    getJson(route('api.public.standings'))->assertNotFound();
});

it('throttles reads per address', function (): void {
    SnapshotPath::fresh();
    config(['sems.rate_limits.read_per_minute' => 3]);

    foreach (range(1, 3) as $attempt) {
        getJson(route('api.public.standings'))->assertNotFound();
    }

    $limited = getJson(route('api.public.standings'));

    $limited->assertStatus(429);
    $limited->assertHeader('Content-Type', 'application/problem+json');
    $limited->assertHeader('Retry-After');
});

it('accepts reads only', function (): void {
    SnapshotPath::fresh();

    postJson(route('api.public.standings'))->assertStatus(405);
    deleteJson(route('api.public.standings'))->assertStatus(405);
});
