<?php

declare(strict_types=1);

use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingWorld;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('limits the reads of a token and answers 429 with Retry-After', function (): void {
    config(['sems.rate_limits.read_per_minute' => 3]);
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat());

    foreach (range(1, 3) as $attempt) {
        JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)->assertOk();
    }

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token);

    $response->assertStatus(429)->assertHeader('Content-Type', 'application/problem+json');
    expect($response->headers->get('Retry-After'))->not->toBeNull();
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/rate-limited');
});

it('limits the writes of a token and answers 429 with Retry-After', function (): void {
    config(['sems.rate_limits.write_per_minute' => 2]);
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat());
    $payload = JudgeApi::payload(1, [['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 8]]);

    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, $payload)->assertOk();
    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, $payload)->assertOk();

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, $payload);

    $response->assertStatus(429);

    expect($response->headers->get('Retry-After'))->not->toBeNull();
});

it('counts the limit per token, so another judge is not slowed down', function (): void {
    config(['sems.rate_limits.read_per_minute' => 1]);
    $scene = JudgingWorld::scene();
    $one = JudgingWorld::token($scene->seat(0));
    $two = JudgingWorld::token($scene->seat(1));

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $one)->assertOk();
    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $one)->assertStatus(429);
    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $two)->assertOk();
});
