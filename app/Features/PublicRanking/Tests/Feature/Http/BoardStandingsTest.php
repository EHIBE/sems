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

use function Pest\Laravel\delete;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withHeaders;

afterEach(function (): void {
    SnapshotPath::cleanUp();
});

it('answers not found with the empty state message before the first release', function (): void {
    SnapshotPath::fresh();

    $response = get(route('board.standings'));

    $response->assertNotFound();
    $response->assertHeader('Content-Type', 'application/json');
    $response->assertHeaderMissing('Set-Cookie');
    $response->assertJson(['message' => 'Standings will appear after the first verified result is released.']);

    expect($response->headers->get('Cache-Control'))->toContain('max-age=15');
});

it('is served from the root of the board folder', function (): void {
    expect(route('board.standings', absolute: false))->toBe('/board/standings.json');
});

it('streams the file with an entity tag and the caching headers of docs/14', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $response = get(route('board.standings'));

    $response->assertOk();
    $response->assertHeader('Content-Type', 'application/json');
    $response->assertHeaderMissing('Set-Cookie');

    expect($response->getContent())->toBe(file_get_contents($path));
    expect($response->headers->get('ETag'))->toMatch('/^"v1-[0-9a-f]{12}"$/');

    $cache = $response->headers->get('Cache-Control');

    expect($cache)->toContain('public');
    expect($cache)->toContain('max-age=15');
    expect($cache)->toContain('stale-while-revalidate=60');
    expect(Releases::decode($response->getContent())['version'])->toBe(1);
});

it('answers 304 without a body when the entity tag still matches', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    $etag = get(route('board.standings'))->headers->get('ETag');

    $response = get(route('board.standings'), ['If-None-Match' => (string) $etag]);

    $response->assertStatus(304);
    $response->assertHeaderMissing('Set-Cookie');

    expect($response->getContent())->toBe('');
    expect($response->headers->get('ETag'))->toBe($etag);
    expect($response->headers->get('Cache-Control'))->toContain('max-age=15');
});

it('answers the new document when the entity tag is stale', function (): void {
    SnapshotPath::fresh();
    $clock = FrozenClock::at('2026-12-14 08:00:00');
    $world = PublicRankingWorld::activeReal();
    Releases::afterReleasing($world);
    $old = (string) get(route('board.standings'))->headers->get('ETag');
    $clock->advanceSeconds(600);
    $world->approve($world->event('Chess'), ['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'], FixtureStandings::at('2026-12-14 08:05:00'));
    Releases::run();

    $response = get(route('board.standings'), ['If-None-Match' => $old]);

    $response->assertOk();

    expect(Releases::decode($response->getContent())['version'])->toBe(2);
    expect($response->headers->get('ETag'))->not->toBe($old);
});

it('answers 200 for an entity tag that is not the current one and for none', function (string $header): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    get(route('board.standings'), ['If-None-Match' => $header])->assertOk();
})->with(['"v0-000000000000"', '"nonsense"', '']);

it('falls back to the newest snapshot of the database when the file is missing', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    unlink($path);

    $response = get(route('board.standings'));

    $response->assertOk();

    expect(Releases::decode($response->getContent())['version'])->toBe(1);
    expect(data_get(Releases::decode($response->getContent()), 'standings.0.department.code'))->toBe('BC');
});

it('falls back to the database when the file is damaged', function (): void {
    $path = SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());
    file_put_contents($path, '{"version":');

    $response = get(route('board.standings'));

    $response->assertOk();

    expect(Releases::decode($response->getContent())['version'])->toBe(1);
});

it('sets no cookie even when the request carries one', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $response = withHeaders(['Cookie' => 'uss_session=abc; XSRF-TOKEN=def'])->get(route('board.standings'));

    $response->assertOk();
    $response->assertHeaderMissing('Set-Cookie');
});

it('carries only allow listed keys and no personal data', function (): void {
    SnapshotPath::fresh();
    FrozenClock::at('2026-12-14 08:00:00');
    Releases::afterReleasing(PublicRankingWorld::activeReal());

    $document = Releases::decode(get(route('board.standings'))->getContent());

    expect(PayloadKeys::violations($document))->toBe([]);
});

it('never serves a snapshot of a rehearsal edition from the database', function (): void {
    SnapshotPath::fresh();
    $edition = EditionFactory::new()->rehearsal()->active()->createOne();
    PublishedSnapshotFactory::new()->forEdition($edition->id)->versioned(1)->createOne();

    get(route('board.standings'))->assertNotFound();
});

it('accepts reads only', function (): void {
    SnapshotPath::fresh();

    post(route('board.standings'))->assertStatus(405);
    delete(route('board.standings'))->assertStatus(405);
});
