<?php

declare(strict_types=1);

use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Judging\Tests\Support\Seat;
use Database\Factories\RoundFactory;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @return list<array{event_entry_id: int, criterion_id: int, value: int|float}>
 */
function judgingApiScores(Scene $scene, int|float $value, ?int $entryPosition = null): array
{
    $scores = [];

    foreach ($scene->entryIds as $position => $entryId) {
        if ($entryPosition !== null && $position !== $entryPosition) {
            continue;
        }

        foreach ($scene->criterionIds as $criterionId) {
            $scores[] = ['event_entry_id' => $entryId, 'criterion_id' => $criterionId, 'value' => $value];
        }
    }

    return $scores;
}

function judgingToken(Seat $seat): string
{
    return JudgingWorld::token($seat);
}

it('lists the event of the token with its judged rounds and the lock state of each', function (): void {
    $scene = JudgingWorld::scene(rounds: 2);
    RoundFactory::new()->forEvent($scene->eventId)->inSequence(5)->informational()->createOne();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(0), [9000, 8000, 7000]);

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), judgingToken($seat));

    $response->assertOk();

    $body = JudgeApi::body($response);
    $rounds = JudgeApi::arrayOf($body['rounds']);

    expect(array_keys($body))->toBe(['assignment_id', 'event', 'rounds']);
    expect($body['assignment_id'])->toBe($seat->assignmentId);
    expect($body['event'])->toBe(['id' => $scene->eventId, 'name' => JudgingWorld::eventName($scene)]);
    expect($rounds)->toHaveCount(2);
    expect($rounds[0])->toBe(['id' => $scene->roundId(0), 'name' => JudgingWorld::roundName($scene->roundId(0)), 'sequence' => 1, 'locked' => true]);
    expect(JudgeApi::arrayOf($rounds[1])['locked'])->toBeFalse();
});

it('shows a round with its entries in performance order, the criteria, the scale and the lock', function (): void {
    $scene = JudgingWorld::scene(entryOrder: [2, 0]);
    $names = JudgingWorld::teamNames($scene);
    $seat = $scene->seat();

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), judgingToken($seat));

    $response->assertOk();

    $body = JudgeApi::body($response);

    expect(array_keys($body))->toBe(['id', 'name', 'entries', 'criteria', 'scale', 'lock']);
    expect($body['entries'])->toBe([
        ['id' => $scene->entryIds[2], 'team_code' => 'CEAS', 'team_name' => $names[$scene->entryIds[2]], 'order' => 1],
        ['id' => $scene->entryIds[0], 'team_code' => 'BC', 'team_name' => $names[$scene->entryIds[0]], 'order' => 2],
        ['id' => $scene->entryIds[1], 'team_code' => 'CEAT', 'team_name' => $names[$scene->entryIds[1]], 'order' => 3],
    ]);
    expect($body['criteria'])->toBe([
        ['id' => $scene->criterionIds[0], 'name' => 'Stage presence', 'weight' => 30],
        ['id' => $scene->criterionIds[1], 'name' => 'Technique', 'weight' => 40],
        ['id' => $scene->criterionIds[2], 'name' => 'Audience impact', 'weight' => 30],
    ]);
    expect($body['scale'])->toBe(['min' => 0, 'max' => 10, 'step' => 0.5]);
    expect($body['lock'])->toBe(['locked' => false, 'locked_at' => null]);
});

it('adds the maximum of each criterion when the setup scores out of the weight', function (): void {
    $scene = JudgingWorld::scene(outOfWeight: true);

    $body = JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), judgingToken($scene->seat())));

    expect($body['criteria'])->toBe([
        ['id' => $scene->criterionIds[0], 'name' => 'Stage presence', 'weight' => 30, 'maximum' => 30],
        ['id' => $scene->criterionIds[1], 'name' => 'Technique', 'weight' => 40, 'maximum' => 40],
        ['id' => $scene->criterionIds[2], 'name' => 'Audience impact', 'weight' => 30, 'maximum' => 30],
    ]);
    expect($body['scale'])->toBe(['min' => 0, 'max' => 100, 'step' => 0.5]);
});

it('shows the lock time in Manila time once the judge has locked', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    $body = JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), judgingToken($seat)));

    expect($body['lock'])->toBe(['locked' => true, 'locked_at' => '2026-12-14T14:00:00+08:00']);
});

it('answers 422 while the scale and the criteria are not set', function (): void {
    $scene = JudgingWorld::scene(configured: false);

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), judgingToken($scene->seat()));

    $response->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['errors'])->toBe(['round' => ['Judging is not set up for this round yet.']]);
});

it('saves draft scores and answers with the own scores of the revision', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($seat), JudgeApi::payload(1, [
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9],
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[1], 'value' => 8.5],
    ]));

    $response->assertOk();

    expect(JudgeApi::body($response))->toBe([
        'scores' => [
            ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9],
            ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[1], 'value' => 8.5],
        ],
        'revision' => 1,
        'locked' => false,
    ]);
    expect(JudgeScore::query()->count())->toBe(2);
});

it('is idempotent when the same scores are sent again', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $payload = JudgeApi::payload(1, judgingApiScores($scene, 8));

    $first = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($seat), $payload);
    $second = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($seat), $payload);

    expect($second->json())->toBe($first->json());
    expect(JudgeScore::query()->count())->toBe(9);
});

it('rejects scores outside the scale or off the step with a 422 problem naming the field', function (int|float|string $value, string $message): void {
    $scene = JudgingWorld::scene();

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($scene->seat()), JudgeApi::payload(1, [
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => $value],
    ]));

    $response->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/validation-failed');
    expect(array_keys(JudgeApi::errors($response)))->toBe(['scores.0.value']);
    expect(JudgeApi::arrayOf(JudgeApi::errors($response)['scores.0.value'])[0])->toBe($message);
    expect(JudgeScore::query()->count())->toBe(0);
})->with([
    'above the maximum' => [10.5, 'The value must be from 0 to 10.'],
    'below the minimum' => [-1, 'The value must be a number from 0 with at most three decimals.'],
    'off the step' => [8.3, 'The value must be a multiple of 0.5 counted from 0.'],
    'too many decimals' => [8.5001, 'The value must be a number from 0 with at most three decimals.'],
    'not a number' => ['abc', 'The value must be a number from 0 with at most three decimals.'],
]);

it('checks each score against the weight of its criterion when the setup scores out of the weight', function (int|float|string $value, string $message): void {
    $scene = JudgingWorld::scene(outOfWeight: true);

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($scene->seat()), JudgeApi::payload(1, [
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => $value],
    ]));

    $response->assertUnprocessable()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::arrayOf(JudgeApi::errors($response)['scores.0.value'])[0])->toBe($message);
    expect(JudgeScore::query()->count())->toBe(0);
})->with([
    'above the weight' => [30.5, 'The highest score for Stage presence is 30.'],
    'far above the weight up to the old scale' => [40, 'The highest score for Stage presence is 30.'],
    'below 0' => [-1, 'The value must be a number from 0 with at most three decimals.'],
    'off the increment' => [8.3, 'The value must be a multiple of 0.5 counted from 0.'],
    'too many decimals' => [8.5001, 'The value must be a number from 0 with at most three decimals.'],
]);

it('accepts 0 and the weight itself when the setup scores out of the weight', function (): void {
    $scene = JudgingWorld::scene(outOfWeight: true);

    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($scene->seat()), JudgeApi::payload(1, [
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 30],
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[1], 'value' => 40],
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[2], 'value' => 0],
    ]))->assertOk();

    expect(JudgeScore::query()->count())->toBe(3);
});

it('validates the shape of the request', function (array $payload, array $fields): void {
    $scene = JudgingWorld::scene();

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($scene->seat()), $payload);

    $response->assertUnprocessable();

    expect(array_keys(JudgeApi::errors($response)))->toBe($fields);
})->with([
    'nothing' => [[], ['revision', 'scores']],
    'no revision' => [['scores' => [['event_entry_id' => 1, 'criterion_id' => 1, 'value' => 8]]], ['revision']],
    'a revision of zero' => [['revision' => 0, 'scores' => [['event_entry_id' => 1, 'criterion_id' => 1, 'value' => 8]]], ['revision']],
    'no scores' => [['revision' => 1, 'scores' => []], ['scores']],
    'a score without a criterion' => [['revision' => 1, 'scores' => [['event_entry_id' => 1, 'value' => 8]]], ['scores.0.criterion_id']],
    'a score without a value' => [['revision' => 1, 'scores' => [['event_entry_id' => 1, 'criterion_id' => 1]]], ['scores.0.value']],
]);

it('rejects an entry or a criterion that is not part of the round', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($scene->seat()), JudgeApi::payload(1, [
        ['event_entry_id' => $other->entryIds[0], 'criterion_id' => $other->criterionIds[0], 'value' => 8],
    ]));

    $response->assertUnprocessable();

    expect(array_keys(JudgeApi::errors($response)))->toBe(['scores.0.event_entry_id', 'scores.0.criterion_id']);
    expect(JudgeScore::query()->count())->toBe(0);
});

it('answers 409 round locked to scores sent after the lock and keeps the locked scores', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    $response = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), judgingToken($seat), JudgeApi::payload(1, judgingApiScores($scene, 1)));

    $response->assertConflict()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/round-locked');
    expect(JudgeApi::body($response)['status'])->toBe(409);
    expect(JudgeApi::body($response)['revision'])->toBe(1);
    expect(JudgeScore::query()->count())->toBe(9);
    expect(JudgeScore::query()->get()->contains(static fn (JudgeScore $score): bool => $score->valueThousandths() === 1000))->toBeFalse();
});

it('locks the round and answers with the lock, then answers the same again', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = judgingToken($seat);
    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(1, judgingApiScores($scene, 8)))->assertOk();

    $first = JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token);
    $second = JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token);

    $first->assertOk();
    expect(JudgeApi::body($first))->toBe(['locked' => true, 'revision' => 1, 'locked_at' => '2026-12-14T14:00:00+08:00']);
    expect($second->json())->toBe($first->json());
});

it('answers 422 to a lock with scores missing', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = judgingToken($seat);
    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(1, judgingApiScores($scene, 8, 0)))->assertOk();

    $response = JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token);

    $response->assertUnprocessable();

    expect(JudgeApi::body($response)['errors'])->toBe(['scores' => ['6 scores are still missing.']]);
});

it('shows only the own scores with the revision and the lock', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    $stranger = $scene->seat(1);
    JudgingFlow::save($stranger, $scene->roundId(), $scene->scoresPerEntry([1000, 1000, 1000]));
    $all = $scene->scoresPerEntry([9500, 8000, 7000]);
    JudgingFlow::save($seat, $scene->roundId(), [$all[0], $all[3]]);

    $response = JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), judgingToken($seat));

    $response->assertOk();

    expect(JudgeApi::body($response))->toBe([
        'scores' => [
            ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9.5],
            ['event_entry_id' => $scene->entryIds[1], 'criterion_id' => $scene->criterionIds[0], 'value' => 8],
        ],
        'revision' => 1,
        'locked' => false,
    ]);
});

it('starts with no scores at the first revision', function (): void {
    $scene = JudgingWorld::scene();

    $body = JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), judgingToken($scene->seat())));

    expect($body)->toBe(['scores' => [], 'revision' => 1, 'locked' => false]);
});

it('follows a COA unlock: the locked revision stays, the next revision opens with a copy and a stale device gets 409', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = judgingToken($seat);
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    expect(JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), $token))['locked'])->toBeTrue();

    resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge mixed up two entries.'));

    $reopened = JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), $token));

    expect($reopened['revision'])->toBe(2);
    expect($reopened['locked'])->toBeFalse();
    expect($reopened['scores'])->toHaveCount(9);

    $stale = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(1, judgingApiScores($scene, 1, 0)));

    $stale->assertConflict();

    expect(JudgeApi::body($stale)['type'])->toBe('https://sems.example/problems/round-locked');

    JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(2, judgingApiScores($scene, 4, 0)))->assertOk();
    $relock = JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token);

    $relock->assertOk();

    expect(JudgeApi::body($relock)['revision'])->toBe(2);
});

it('tabulates when the last judge locks over the api and shows the judge nothing of it', function (): void {
    $scene = JudgingWorld::scene();
    $responses = [];

    foreach ($scene->seats as $seat) {
        $token = judgingToken($seat);
        JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(1, judgingApiScores($scene, 8)))->assertOk();
        $responses[] = JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token);
    }

    foreach ($responses as $response) {
        $response->assertOk();
        expect(array_keys(JudgeApi::body($response)))->toBe(['locked', 'revision', 'locked_at']);
    }

    expect(JudgingFlow::versions($scene))->toHaveCount(1);
});
