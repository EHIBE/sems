<?php

declare(strict_types=1);

use App\Features\Health\Actions\CheckServiceHealthAction;
use App\Features\Health\Tests\Support\BrokenCacheStore;
use App\Features\Health\Tests\Support\RecordingCacheStore;
use App\Features\Health\Tests\Support\RecordingLogger;
use App\Features\Health\Tests\Support\RivalProbeCacheStore;
use App\Features\Health\Tests\Support\UnreadableCacheStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\QueryException;
use Illuminate\Database\SQLiteConnection;
use Psr\Log\LoggerInterface;

use function Pest\Laravel\getJson;
use function Pest\Laravel\instance;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

function healthDatabaseThatIsDown(): SQLiteConnection
{
    return new SQLiteConnection(static function (): never {
        throw new PDOException('SQLSTATE[HY000]: General error: db-host-7.internal is not answering');
    });
}

it('answers ok with exactly one key when the database and the cache work', function (): void {
    getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok'])
        ->assertHeader('Content-Type', 'application/json');
});

it('is served at a stable named route', function (): void {
    expect(route('api.health', absolute: false))->toBe('/api/v1/health');
});

it('is never cached', function (): void {
    $response = getJson('/api/v1/health');

    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});

it('answers guests and ignores a bearer token that means nothing', function (): void {
    withToken('not-a-real-token')->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('answers degraded with 503 when the database does not answer', function (): void {
    instance(ConnectionInterface::class, healthDatabaseThatIsDown());

    getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertExactJson(['status' => 'degraded']);
});

it('answers degraded with 503 when the cache returns nothing it was given', function (): void {
    instance(CacheRepository::class, new Repository(new UnreadableCacheStore));

    getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertExactJson(['status' => 'degraded']);
});

it('answers degraded with 503 when the cache raises an error', function (): void {
    instance(CacheRepository::class, new Repository(new BrokenCacheStore));

    getJson('/api/v1/health')
        ->assertStatus(503)
        ->assertExactJson(['status' => 'degraded']);
});

it('never leaks versions, hosts, counts, errors or settings in either answer', function (): void {
    $healthy = (string) getJson('/api/v1/health')->getContent();
    instance(ConnectionInterface::class, healthDatabaseThatIsDown());
    $degraded = (string) getJson('/api/v1/health')->getContent();

    foreach ([$healthy, $degraded] as $body) {
        expect($body)->not->toContain(PHP_VERSION);
        expect($body)->not->toContain(app()->version());
        expect($body)->not->toContain('db-host-7');
        expect($body)->not->toContain('is not answering');
        expect($body)->not->toContain('trackbase');
        expect($body)->not->toContain('exception');
        expect($body)->not->toContain('queue');
    }

    expect($healthy)->toBe('{"status":"ok"}');
    expect($degraded)->toBe('{"status":"degraded"}');
});

it('logs the failing part without the error message', function (): void {
    $logger = new RecordingLogger;
    instance(LoggerInterface::class, $logger);
    instance(ConnectionInterface::class, healthDatabaseThatIsDown());

    getJson('/api/v1/health')->assertStatus(503);

    expect($logger->records)->toHaveCount(1)
        ->and($logger->records[0][0])->toBe('warning')
        ->and($logger->records[0][1])->toBe('Health check: the database did not answer.')
        ->and($logger->records[0][2])->toBe(['exception' => QueryException::class]);
});

it('does not touch the cache when the database is already down', function (): void {
    $store = new RecordingCacheStore;
    instance(CacheRepository::class, new Repository($store));
    instance(ConnectionInterface::class, healthDatabaseThatIsDown());

    getJson('/api/v1/health')->assertStatus(503);

    expect($store->written)->toBe([]);
});

it('probes the cache with a key of its own for every request and removes it again', function (): void {
    $store = new RecordingCacheStore;
    instance(CacheRepository::class, new Repository($store));

    getJson('/api/v1/health')->assertOk();
    getJson('/api/v1/health')->assertOk();

    expect($store->written)->toHaveCount(2)
        ->and($store->written[0])->not->toBe($store->written[1])
        ->and($store->written[0])->toStartWith('health:service:probe:')
        ->and($store->written[1])->toStartWith('health:service:probe:')
        ->and($store->get($store->written[0]))->toBeNull()
        ->and($store->get($store->written[1]))->toBeNull();
});

it('is not confused by another request probing the cache at the same moment', function (): void {
    $store = new RivalProbeCacheStore;
    instance(CacheRepository::class, new Repository($store));

    getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('only answers GET', function (): void {
    postJson('/api/v1/health')->assertStatus(405);
});

it('limits reads and answers with a rate-limited problem document', function (): void {
    config(['uss.rate_limits.read_per_minute' => 2]);

    getJson('/api/v1/health')->assertOk();
    getJson('/api/v1/health')->assertOk();

    getJson('/api/v1/health')
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After');
});

it('reports the same answer the action gives', function (): void {
    expect(resolve(CheckServiceHealthAction::class)->execute()->status->value)->toBe('ok');
});
