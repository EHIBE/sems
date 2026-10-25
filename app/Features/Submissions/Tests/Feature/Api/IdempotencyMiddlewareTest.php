<?php

declare(strict_types=1);

use App\Features\Submissions\Api\Middleware\EnforceIdempotency;
use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\PhotoFiles;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use Illuminate\Cache\CacheManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;

const MIDDLEWARE_KEY = 'f0e1d2c3-b4a5-4968-8776-65544332211f';

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 06:00:00');
});

/**
 * @return array<string, mixed>
 */
function middlewarePayload(int $entryA, int $entryB, bool $reversedKeys = false, bool $swappedEntries = false): array
{
    $first = ['event_entry_id' => $entryA, 'status' => 'competing', 'rank' => 1];
    $second = ['event_entry_id' => $entryB, 'status' => 'competing', 'rank' => 2];

    if ($reversedKeys) {
        $first = array_reverse($first, true);
        $second = array_reverse($second, true);
    }

    return [
        'client_uuid' => MIDDLEWARE_KEY,
        'entries' => $swappedEntries ? [$second, $first] : [$first, $second],
    ];
}

it('stores the key with the actor, the route, the request hash, the status and the body', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);

    $response = Api::json('POST', $url, $volunteer->token, middlewarePayload(...$event->entryIds), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();

    $stored = IdempotencyKey::query()->firstOrFail();

    expect($stored->key)->toBe(MIDDLEWARE_KEY)
        ->and($stored->actor_id)->toBe($volunteer->userId)
        ->and($stored->route)->toBe('api.volunteer.results.store')
        ->and($stored->request_hash)->toMatch('/^[0-9a-f]{64}$/')
        ->and($stored->response_status)->toBe(201)
        ->and(CanonicalJson::of($stored->response_body))->toBe(CanonicalJson::of($response->json()))
        ->and($stored->expires_at->toIso8601String())->toBe('2026-12-21T06:00:00+00:00');
});

it('stores the key in lower case so a retry in capitals still matches', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);
    $payload = middlewarePayload(...$event->entryIds);

    Api::json('POST', $url, $volunteer->token, $payload, ['Idempotency-Key' => strtoupper(MIDDLEWARE_KEY)])->assertCreated();
    Api::json('POST', $url, $volunteer->token, $payload, ['Idempotency-Key' => MIDDLEWARE_KEY])->assertOk();

    expect(IdempotencyKey::query()->firstOrFail()->key)->toBe(MIDDLEWARE_KEY)
        ->and(ResultVersion::query()->count())->toBe(1);
});

it('does not depend on the order of the keys in the payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);
    [$entryA, $entryB] = $event->entryIds;

    Api::json('POST', $url, $volunteer->token, middlewarePayload($entryA, $entryB), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();

    Api::json('POST', $url, $volunteer->token, array_reverse(middlewarePayload($entryA, $entryB, reversedKeys: true), true), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertOk();
});

it('treats a different order of a list as a different payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);
    [$entryA, $entryB] = $event->entryIds;

    Api::json('POST', $url, $volunteer->token, middlewarePayload($entryA, $entryB), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();

    Api::json('POST', $url, $volunteer->token, middlewarePayload($entryA, $entryB, swappedEntries: true), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertUnprocessable();
});

it('replays the winner when another request stored the same key while this one was processing', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);
    $payload = middlewarePayload(...$event->entryIds);

    $first = Api::json('POST', $url, $volunteer->token, $payload, ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();
    $winner = IdempotencyKey::query()->firstOrFail()->only(['key', 'actor_id', 'route', 'request_hash', 'response_status', 'response_body', 'expires_at']);
    DB::table('result_entries')->delete();
    DB::table('result_versions')->delete();
    DB::table('idempotency_keys')->delete();

    ResultVersion::creating(static function () use ($winner): void {
        IdempotencyKey::query()->create($winner);
    });

    try {
        $loser = Api::json('POST', $url, $volunteer->token, $payload, ['Idempotency-Key' => MIDDLEWARE_KEY]);
    } finally {
        app('events')->forget('eloquent.creating: '.ResultVersion::class);
    }

    $loser->assertOk()->assertHeader('Idempotency-Replayed', 'true');
    expect(CanonicalJson::of($loser->json()))->toBe(CanonicalJson::of($first->json()));
    expect(IdempotencyKey::query()->count())->toBe(1);
});

it('refuses with 422 when the key stored meanwhile belongs to a different payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);

    ResultVersion::creating(static function () use ($volunteer): void {
        IdempotencyKey::query()->create([
            'key' => MIDDLEWARE_KEY,
            'actor_id' => $volunteer->userId,
            'route' => 'api.volunteer.results.store',
            'request_hash' => str_repeat('a', 64),
            'response_status' => 201,
            'response_body' => ['id' => 1],
            'expires_at' => CarbonImmutable::parse('2026-12-21 06:00:00', 'UTC'),
        ]);
    });

    try {
        $response = Api::json('POST', $url, $volunteer->token, middlewarePayload(...$event->entryIds), ['Idempotency-Key' => MIDDLEWARE_KEY]);
    } finally {
        app('events')->forget('eloquent.creating: '.ResultVersion::class);
    }

    $response->assertUnprocessable()->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused');
});

it('answers 409 while the same key is still being processed by another request', function (): void {
    app()->bind(EnforceIdempotency::class, fn (): EnforceIdempotency => new EnforceIdempotency(resolve(Clock::class), resolve(CacheManager::class), 0));
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);
    $lock = Cache::lock('sems:idempotency:'.MIDDLEWARE_KEY, 30);

    expect($lock->get())->toBeTrue();

    Api::json('POST', $url, $volunteer->token, middlewarePayload(...$event->entryIds), ['Idempotency-Key' => MIDDLEWARE_KEY])
        ->assertConflict()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/version-conflict')
        ->assertJsonPath('retryable', true);
    expect(ResultVersion::query()->count())->toBe(0);

    $lock->release();

    Api::json('POST', $url, $volunteer->token, middlewarePayload(...$event->entryIds), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();
});

it('releases the lock after a request so the next one with the key is not held up', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $url = route('api.volunteer.results.store', ['event' => $event->eventId], false);

    Api::json('POST', $url, $volunteer->token, [], ['Idempotency-Key' => MIDDLEWARE_KEY])->assertUnprocessable();

    $lock = Cache::lock('sems:idempotency:'.MIDDLEWARE_KEY, 30);

    expect($lock->get())->toBeTrue();
});

it('never stores the photo bytes in the stored response', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->byUser($volunteer->userId)->createOne();
    Storage::fake('local');

    Api::upload(route('api.volunteer.results.attachments.store', ['version' => $version->id], false), $volunteer->token, PhotoFiles::jpeg(), ['Idempotency-Key' => MIDDLEWARE_KEY])->assertCreated();

    $stored = IdempotencyKey::query()->firstOrFail();

    $bodyKeys = array_keys($stored->response_body);
    sort($bodyKeys);
    expect($bodyKeys)->toBe(['created_at', 'forfeit_report_id', 'id', 'kind', 'mime', 'result_version_id', 'size']);
    expect(strlen((string) json_encode($stored->response_body)))->toBeLessThan(500);
});
