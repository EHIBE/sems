<?php

declare(strict_types=1);

use App\Features\Submissions\Models\IdempotencyKey;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Tests\Support\Api;
use App\Features\Submissions\Tests\Support\AuditRows;
use App\Features\Submissions\Tests\Support\EventFixture;
use App\Features\Submissions\Tests\Support\Json;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Arr;
use Tests\Support\CanonicalJson;

const API_SUBMIT_KEY = '0f8fad5b-d9cb-469f-a165-70867728950e';

function submitUrl(int $eventId): string
{
    return route('api.volunteer.results.store', ['event' => $eventId], false);
}

/**
 * @param  array<string, mixed>  $overrides
 * @param  array<int, int>  $ranks  Rank of each entry by position, defaults to 1, 2, 3
 * @param  array<int, int|float|string|null>  $scores  Raw score of each entry by position, defaults to 78 for the first
 * @return array<string, mixed>
 */
function submitPayload(EventFixture $event, array $overrides = [], array $ranks = [], array $scores = []): array
{
    $entries = [];

    foreach ($event->entryIds as $position => $entryId) {
        $entries[] = [
            'event_entry_id' => $entryId,
            'status' => 'competing',
            'rank' => $ranks[$position] ?? $position + 1,
            'raw_score' => array_key_exists($position, $scores) ? $scores[$position] : ($position === 0 ? 78 : null),
        ];
    }

    return [
        'client_uuid' => API_SUBMIT_KEY,
        'round_id' => null,
        'client_created_at' => '2026-12-14T14:02:11+08:00',
        'entries' => $entries,
        'remarks' => 'Match ended on time',
        'photos_expected' => 2,
        ...$overrides,
    ];
}

beforeEach(function (): void {
    SubmissionsWorld::freezeClock('2026-12-14 06:02:14');
});

it('creates the result and answers 201 with the volunteer resource', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = Api::volunteer($event->eventId);

    $response = Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY]);

    $version = ResultVersion::query()->firstOrFail();

    $response->assertCreated()->assertExactJson([
        'id' => $version->id,
        'event_id' => $event->eventId,
        'version_number' => 1,
        'round_id' => null,
        'state' => 'submitted',
        'corrected' => false,
        'entries' => [
            ['event_entry_id' => $event->entryIds[0], 'status' => 'competing', 'rank' => 1, 'raw_score' => 78, 'period_scores' => null],
            ['event_entry_id' => $event->entryIds[1], 'status' => 'competing', 'rank' => 2, 'raw_score' => null, 'period_scores' => null],
            ['event_entry_id' => $event->entryIds[2], 'status' => 'competing', 'rank' => 3, 'raw_score' => null, 'period_scores' => null],
        ],
        'remarks' => 'Match ended on time',
        'photos_expected' => 2,
        'photos_pending' => true,
        'submitted_at' => '2026-12-14T14:02:14+08:00',
        'rejection_reason' => null,
    ]);
    expect($version->created_by)->toBe($volunteer->userId)
        ->and($version->client_uuid)->toBe(API_SUBMIT_KEY)
        ->and(ResultEntry::query()->count())->toBe(3);
});

it('keeps a fractional raw score exact', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event, scores: [71.5, 0.125]);

    $response = Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY]);

    $response->assertCreated()
        ->assertJsonPath('entries.0.raw_score', 71.5)
        ->assertJsonPath('entries.1.raw_score', 0.125);
    expect(ResultEntry::query()->orderBy('id')->pluck('raw_score')->all())->toBe(['71.500', '0.125']);
});

it('stores a raw score sent as a plain decimal string exactly', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event, scores: ['71.5', '0.125']);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertCreated()
        ->assertJsonPath('entries.0.raw_score', 71.5)
        ->assertJsonPath('entries.1.raw_score', 0.125);
    expect(ResultEntry::query()->orderBy('id')->pluck('raw_score')->all())->toBe(['71.500', '0.125']);
});

it('never stores a score the request rule refuses as zero', function (string $score): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event, scores: [$score]);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['entries.0.raw_score']);
    expect(ResultEntry::query()->count())->toBe(0)
        ->and(ResultVersion::query()->count())->toBe(0);
})->with(['.5', '+5', '5.']);

it('audits the submission with the request metadata of the actor', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();

    $audit = AuditRows::all('result.submitted');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($volunteer->userId)
        ->and($audit[0]['edition_id'])->toBe($event->editionId);
});

it('replays the stored response with 200 for the same key and payload and writes nothing new', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event);

    $first = Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();
    $second = Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY]);

    $second->assertOk()->assertHeader('Idempotency-Replayed', 'true');
    expect(CanonicalJson::of($second->json()))->toBe(CanonicalJson::of($first->json()));
    expect(ResultVersion::query()->count())->toBe(1)
        ->and(AuditRows::all('result.submitted'))->toHaveCount(1)
        ->and(IdempotencyKey::query()->count())->toBe(1);
});

it('answers 422 idempotency-key-reused for the same key with a different payload', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event, ['remarks' => 'Changed my mind']), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused')
        ->assertJsonPath('status', 422);
    expect(ResultVersion::query()->count())->toBe(1);
});

it('refuses a key that another volunteer or another event already used', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    $vic = Api::volunteer($event->eventId);
    $dan = Api::volunteer($event->eventId);
    SubmissionsWorld::assign($other->eventId, $vic->userId);

    Api::json('POST', submitUrl($event->eventId), $vic->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();

    Api::json('POST', submitUrl($event->eventId), $dan->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused');
    Api::json('POST', submitUrl($other->eventId), $vic->token, submitPayload($other), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertJsonPath('type', 'https://sems.example/problems/idempotency-key-reused');
});

it('requires an idempotency key that is a version 4 uuid', function (?string $key): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $headers = $key === null ? [] : ['Idempotency-Key' => $key];

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), $headers)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/validation-failed')
        ->assertJsonStructure(['errors' => ['Idempotency-Key']]);
    expect(ResultVersion::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'not a uuid' => ['abc'],
    'uuid version 1' => ['6ba7b810-9dad-11d1-80b4-00c04fd430c8'],
    'uuid without dashes' => ['0f8fad5bd9cb469fa16570867728950e'],
]);

it('does not remember a failed request so the corrected one can use the same key', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $broken = submitPayload($event, ['entries' => []]);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $broken, ['Idempotency-Key' => API_SUBMIT_KEY])->assertUnprocessable();

    expect(IdempotencyKey::query()->count())->toBe(0);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();
});

it('expires a stored key after the retention period', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $clock = SubmissionsWorld::freezeClock('2026-12-14 06:02:14');

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();

    expect(IdempotencyKey::query()->firstOrFail()->expires_at->toIso8601String())->toBe('2026-12-21T06:02:14+00:00');

    $clock->advance('+8 days');
    ResultVersion::query()->update(['state' => 'rejected']);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event, ['client_uuid' => '3f9a8f5e-6a59-4d6b-9f9b-0c3a1a0c2b11']), ['Idempotency-Key' => API_SUBMIT_KEY])->assertCreated();
    expect(IdempotencyKey::query()->count())->toBe(1);
});

it('answers 422 with field errors keyed by position when the ranking is not valid', function (): void {
    $event = SubmissionsWorld::event(entries: 3);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event, ranks: [1, 2, 5]);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://sems.example/problems/validation-failed',
            'title' => 'Validation failed',
            'status' => 422,
            'detail' => 'The result cannot be saved.',
            'errors' => ['entries.2.rank' => ['Ranks must be a valid ordering with no gaps.']],
        ]);
});

it('answers 422 for input the request cannot even parse', function (string $field, mixed $value): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event);
    Arr::set($payload, $field, $value);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonValidationErrors([$field]);
    expect(ResultVersion::query()->count())->toBe(0);
})->with([
    'client uuid not a uuid' => ['client_uuid', 'nope'],
    'client uuid version 1' => ['client_uuid', '6ba7b810-9dad-11d1-80b4-00c04fd430c8'],
    'round id not a number' => ['round_id', 'abc'],
    'device time not a date' => ['client_created_at', 'not-a-date'],
    'unknown status' => ['entries.0.status', 'winner'],
    'rank zero' => ['entries.0.rank', 0],
    'rank text' => ['entries.0.rank', 'first'],
    'rank above the column' => ['entries.0.rank', 70000],
    'negative score' => ['entries.0.raw_score', -1],
    'score with four decimals' => ['entries.0.raw_score', 1.2345],
    'score above the column' => ['entries.0.raw_score', 100000],
    'score with a leading dot' => ['entries.0.raw_score', '.5'],
    'score with a leading plus' => ['entries.0.raw_score', '+5'],
    'score with a trailing dot' => ['entries.0.raw_score', '5.'],
    'score in exponent notation' => ['entries.0.raw_score', '1e2'],
    'score as text' => ['entries.0.raw_score', 'high'],
    'score as a boolean' => ['entries.0.raw_score', true],
    'score as a list' => ['entries.0.raw_score', [1]],
    'entry id not a number' => ['entries.0.event_entry_id', 'x'],
    'remarks not a string' => ['remarks', ['a']],
    'remarks too long' => ['remarks', str_repeat('a', 2001)],
    'four photos' => ['photos_expected', 4],
    'negative photos' => ['photos_expected', -1],
    'entries not a list' => ['entries', 'all'],
]);

it('answers 422 for an empty body', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, [], ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['client_uuid', 'entries']);
});

it('answers 409 with the current state when the scope is already taken', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->approved()->createOne();

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertConflict()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJson([
            'type' => 'https://sems.example/problems/version-conflict',
            'status' => 409,
            'current' => ['version_number' => 1, 'state' => 'approved'],
            'retryable' => false,
        ]);
});

it('says a scope conflict is not retryable whichever version holds the scope', function (string $state): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    ResultVersionFactory::new()->forEvent($event->eventId)->numbered(1)->state(['state' => $state])->createOne();

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertConflict()
        ->assertJsonPath('current.state', $state)
        ->assertJsonPath('retryable', false);
})->with(['submitted', 'under_review', 'approved', 'locked']);

it('answers 409 for a locked event and says it is not retryable', function (): void {
    $event = SubmissionsWorld::event(entries: 2, locked: true);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertConflict()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('detail', 'The event is locked and takes no new results.')
        ->assertJsonPath('retryable', false);
});

it('answers 409 for a closed edition and says it is not retryable', function (): void {
    $event = SubmissionsWorld::event(EditionFactory::new()->real()->closed()->createOne()->id, entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    $response = Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertConflict()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/version-conflict')
        ->assertJsonPath('detail', 'This edition is closed.')
        ->assertJsonPath('retryable', false);

    expect(Json::keys($response))->not->toContain('current');
    expect(ResultVersion::query()->count())->toBe(0);
});

it('answers 404 and audits when the volunteer is not assigned, and never confirms that the event exists', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $stranger = Api::volunteer();

    $unassigned = Api::json('POST', submitUrl($event->eventId), $stranger->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY]);
    $missing = Api::json('POST', submitUrl(987654), $stranger->token, submitPayload($event), ['Idempotency-Key' => '3f9a8f5e-6a59-4d6b-9f9b-0c3a1a0c2b11']);

    $unassigned->assertNotFound()->assertHeader('Content-Type', 'application/problem+json')->assertJsonPath('type', 'https://sems.example/problems/not-found');
    $missing->assertNotFound();
    expect($unassigned->json('detail'))->toBe($missing->json('detail'));
    expect(AuditRows::all('auth.denied'))->toHaveCount(1);
    expect(ResultVersion::query()->count())->toBe(0);
});

it('answers 403 for a judged event', function (): void {
    $event = SubmissionsWorld::event(entries: 2, judged: true);
    $volunteer = Api::volunteer($event->eventId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertForbidden()
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden');
});

it('answers 404 for an event id that is not a number', function (): void {
    $volunteer = Api::volunteer();

    Api::json('POST', '/api/v1/volunteer/events/abc/results', $volunteer->token, [], ['Idempotency-Key' => API_SUBMIT_KEY])->assertNotFound();
});

it('answers 401 without a token and for a malformed, expired or revoked one', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $user = UserFactory::new()->volunteer()->createOne();
    SubmissionsWorld::assign($event->eventId, $user->id);
    $expired = $user->createToken('old', ['volunteer'], now()->subMinute())->plainTextToken;
    $revoked = $user->createToken('revoked', ['volunteer']);
    $revoked->accessToken->delete();

    foreach ([null, 'garbage', $expired, $revoked->plainTextToken] as $token) {
        Api::json('POST', submitUrl($event->eventId), $token, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
            ->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'https://sems.example/problems/unauthenticated');
    }

    expect(ResultVersion::query()->count())->toBe(0);
});

it('answers 403 for a token without the volunteer ability', function (): void {
    $event = SubmissionsWorld::event(entries: 2);

    Api::json('POST', submitUrl($event->eventId), Api::tokenWithAbilities('judge:event:'.$event->eventId), submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertForbidden()
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden');
});

it('answers 403 and audits a staff account even when its token carries the volunteer ability', function (Role $role): void {
    $event = SubmissionsWorld::event(entries: 2);

    Api::json('POST', submitUrl($event->eventId), Api::staffToken($role), submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertForbidden();

    $audit = AuditRows::all('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('submissions.submit');
    expect(ResultVersion::query()->count())->toBe(0);
})->with([Role::Admin, Role::Organizer, Role::Tabulator, Role::Publication]);

it('blocks a volunteer who still has to change the password', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $user = UserFactory::new()->volunteer()->mustChangePassword()->createOne();
    SubmissionsWorld::assign($event->eventId, $user->id);

    Api::json('POST', submitUrl($event->eventId), $user->createToken('t', ['volunteer'])->plainTextToken, submitPayload($event), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertForbidden()
        ->assertJsonPath('detail', 'password-change-required');
});

it('limits writes per token and answers with a rate limit problem', function (): void {
    config(['sems.rate_limits.write_per_minute' => 2]);
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $payload = submitPayload($event, ['entries' => []]);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])->assertUnprocessable();
    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])->assertUnprocessable();
    Api::json('POST', submitUrl($event->eventId), $volunteer->token, $payload, ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited');
});

it('only answers POST on the create route', function (string $method): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);

    Api::json($method, submitUrl($event->eventId), $volunteer->token)->assertStatus(405);
})->with(['GET', 'PUT', 'PATCH', 'DELETE']);

it('accepts a result for an informational round', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = Api::volunteer($event->eventId);
    $roundId = SubmissionsWorld::round($event->eventId);
    SubmissionsWorld::assign($event->eventId, $volunteer->userId, roundId: $roundId);

    Api::json('POST', submitUrl($event->eventId), $volunteer->token, submitPayload($event, ['round_id' => $roundId]), ['Idempotency-Key' => API_SUBMIT_KEY])
        ->assertCreated()
        ->assertJsonPath('round_id', $roundId);
});
