<?php

declare(strict_types=1);

use App\Features\Judging\Models\Judge;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Authorization\TokenAbilities;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('revokes a judge token on logout and refuses the same token afterwards', function (): void {
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat());

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)->assertOk();
    expect(PersonalAccessToken::query()->count())->toBe(1);

    $response = JudgeApi::json('POST', route('api.auth.logout', [], false), $token);

    $response->assertNoContent();

    expect(PersonalAccessToken::query()->count())->toBe(0);

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)->assertUnauthorized();
    JudgeApi::json('POST', route('api.auth.logout', [], false), $token)->assertUnauthorized();
});

it('revokes only the token that was used', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $seat = $scene->seat();
    $first = JudgingWorld::token($seat);
    $second = JudgingWorld::token($other->seat());
    $secondOfSameJudge = Judge::query()->findOrFail($seat->judgeId)->createToken('second device', [TokenAbilities::judgeEvent($scene->eventId)], CarbonImmutable::parse('2027-01-01', 'UTC'))->plainTextToken;

    JudgeApi::json('POST', route('api.auth.logout', [], false), $first)->assertNoContent();

    expect(PersonalAccessToken::query()->count())->toBe(2);
    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $second)->assertOk();
    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $secondOfSameJudge)->assertOk();
});

it('answers 401 to a logout without a token', function (): void {
    JudgingWorld::scene();

    JudgeApi::json('POST', route('api.auth.logout', [], false))->assertUnauthorized();
});
