<?php

declare(strict_types=1);

use App\Features\Judging\Models\Judge;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

function judgingLoginUrl(): string
{
    return JudgeApi::url('api.auth.judge.login');
}

it('answers a correct login with the token, its expiry in Manila time and the judge', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $response = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]);

    $response->assertOk();

    $body = JudgeApi::body($response);

    expect(array_keys($body))->toBe(['token', 'expires_at', 'abilities', 'judge']);
    expect($body['token'])->toMatch('/^\d+\|sems_/');
    expect($body['expires_at'])->toBe('2026-12-15T00:00:00+08:00');
    expect($body['abilities'])->toBe(["judge:event:{$scene->eventId}"]);
    expect($body['judge'])->toBe(['handle' => $seat->handle, 'name' => 'Judge 1', 'assignment_id' => $seat->assignmentId]);
    expect(PersonalAccessToken::query()->count())->toBe(1);
});

it('gives a token that works on the judge endpoints', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = JudgeApi::body(JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]))['token'];

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), is_string($token) ? $token : null);

    $response->assertOk();

    expect(JudgeApi::body($response)['event'])->toBe(['id' => $scene->eventId, 'name' => JudgingWorld::eventName($scene)]);
    expect(JudgeApi::body($response)['assignment_id'])->toBe($seat->assignmentId);
});

it('answers a wrong pin and an unknown handle with the same 401 problem', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $wrong = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => '999999']);
    $unknown = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => 'NOBODY-J9', 'pin' => '999999']);

    $wrong->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
    $unknown->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
    expect($unknown->json())->toBe($wrong->json());
    expect(JudgeApi::body($wrong))->toBe([
        'type' => 'https://sems.example/problems/unauthenticated',
        'title' => 'Unauthenticated',
        'status' => 401,
        'detail' => 'The credentials are invalid.',
    ]);
});

it('answers a correct pin after the sign-in window with the 403 sign-in-window-closed problem and a wrong pin with the generic 401', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingWorld::freezeClock('2026-12-14 16:00:01');

    $closed = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]);
    $wrong = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => '999999']);

    $closed->assertForbidden()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($closed))->toBe([
        'type' => 'https://sems.example/problems/forbidden',
        'title' => 'Forbidden',
        'status' => 403,
        'detail' => 'sign-in-window-closed',
    ]);
    $wrong->assertUnauthorized();
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('locks a real handle after five failures with a 429 problem and the seconds to wait', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $statuses = [];
    $last = null;

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $last = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => '000000']);
        $statuses[] = $last->getStatusCode();
    }

    expect($statuses)->toBe([401, 401, 401, 401, 429]);
    expect($last)->not->toBeNull();

    $last?->assertHeader('Content-Type', 'application/problem+json')->assertHeader('Retry-After', '900');

    $body = $last instanceof TestResponse ? JudgeApi::body($last) : [];

    expect($body['type'] ?? null)->toBe('https://sems.example/problems/rate-limited');
    expect($body['title'] ?? null)->toBe('Rate limited');
    expect($body['status'] ?? null)->toBe(429);
    expect($body['detail'] ?? null)->toBe('Too many attempts. Try again later.');
    expect(AuditRows::count('judge.lockout'))->toBe(1);
});

it('locks an unknown handle the same way, with the same problem', function (): void {
    JudgingWorld::scene();
    $statuses = [];
    $last = null;

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $last = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => 'NOBODY-J9', 'pin' => '000000']);
        $statuses[] = $last->getStatusCode();
    }

    expect($statuses)->toBe([401, 401, 401, 401, 429]);
    expect($last)->not->toBeNull();

    $last?->assertHeader('Content-Type', 'application/problem+json');

    $body = $last instanceof TestResponse ? JudgeApi::body($last) : [];

    expect((int) $last?->headers->get('Retry-After'))->toBeBetween(898, 900);
    expect($body['type'] ?? null)->toBe('https://sems.example/problems/rate-limited');
    expect($body['title'] ?? null)->toBe('Rate limited');
    expect($body['status'] ?? null)->toBe(429);
    expect($body['detail'] ?? null)->toBe('Too many attempts. Try again later.');
    expect(AuditRows::count('judge.lockout'))->toBe(1);
});

it('refuses the correct pin of a locked handle with the lock and never issues a token', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    Judge::query()->whereKey($seat->judgeId)->update(['failed_attempts' => 5, 'locked_until' => '2026-12-14 06:10:00']);

    $response = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]);

    $response->assertStatus(429)->assertHeader('Retry-After', '600');
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('limits the login to five attempts a minute per address', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    foreach (['A1', 'A2', 'A3', 'A4', 'A5'] as $handle) {
        JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $handle, 'pin' => '000000'])->assertUnauthorized();
    }

    $response = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]);

    $response->assertStatus(429)->assertHeader('Content-Type', 'application/problem+json');
    expect($response->headers->get('Retry-After'))->not->toBeNull();
    expect(PersonalAccessToken::query()->count())->toBe(0);
});

it('validates the handle and the pin', function (array $payload, array $fields): void {
    $response = JudgeApi::json('POST', judgingLoginUrl(), null, $payload);

    $response->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
    expect(array_keys(JudgeApi::errors($response)))->toBe($fields);
})->with([
    'nothing' => [[], ['handle', 'pin']],
    'no pin' => [['handle' => 'HYS-J01'], ['pin']],
    'no handle' => [['pin' => '123456'], ['handle']],
    'an array handle' => [['handle' => ['x'], 'pin' => '123456'], ['handle']],
]);

it('does not start a session or set a cookie', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $response = JudgeApi::json('POST', judgingLoginUrl(), null, ['handle' => $seat->handle, 'pin' => $seat->pin]);

    expect($response->headers->getCookies())->toBe([]);
});
