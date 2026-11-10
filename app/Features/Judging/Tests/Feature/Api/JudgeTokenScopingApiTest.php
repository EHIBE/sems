<?php

declare(strict_types=1);

use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Carbon\CarbonImmutable;
use Database\Factories\RoundFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

dataset('judging round routes', [
    'show' => ['GET', 'api.judge.rounds.show'],
    'my scores' => ['GET', 'api.judge.rounds.my-scores'],
    'save scores' => ['PUT', 'api.judge.rounds.scores.update'],
    'lock' => ['POST', 'api.judge.rounds.lock'],
]);

dataset('judging every judge route', [
    'assignments' => ['GET', 'api.judge.assignments'],
    'show' => ['GET', 'api.judge.rounds.show'],
    'my scores' => ['GET', 'api.judge.rounds.my-scores'],
    'save scores' => ['PUT', 'api.judge.rounds.scores.update'],
    'lock' => ['POST', 'api.judge.rounds.lock'],
]);

function judgingRouteUrl(string $name, int $round): string
{
    return $name === 'api.judge.assignments' ? JudgeApi::url($name) : JudgeApi::url($name, $round);
}

/**
 * @return array<string, mixed>
 */
function judgingRouteBody(string $name, int $revision = 1): array
{
    return $name === 'api.judge.rounds.scores.update' ? JudgeApi::payload($revision, [['event_entry_id' => 1, 'criterion_id' => 1, 'value' => 8]]) : [];
}

it('answers 401 without a token', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();

    $response = JudgeApi::json($method, judgingRouteUrl($name, $scene->roundId()), null, judgingRouteBody($name));

    $response->assertUnauthorized()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/unauthenticated');
})->with('judging every judge route');

it('answers 401 to a token that does not exist', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();

    JudgeApi::json($method, judgingRouteUrl($name, $scene->roundId()), '999|not-a-token', judgingRouteBody($name))->assertUnauthorized();
})->with('judging every judge route');

it('answers 401 to an expired token', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat(), CarbonImmutable::now()->subMinute());

    $response = JudgeApi::json($method, judgingRouteUrl($name, $scene->roundId()), $token, judgingRouteBody($name));

    $response->assertUnauthorized();

    expect(JudgeScore::query()->count())->toBe(0);
})->with('judging every judge route');

it('answers 403 to a volunteer token and audits the attempt', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $token = $volunteer->createToken('volunteer-pwa', ['volunteer'])->plainTextToken;

    $response = JudgeApi::json($method, judgingRouteUrl($name, $scene->roundId()), $token, judgingRouteBody($name));

    $response->assertForbidden()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/forbidden');

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_id'])->toBe($volunteer->id);
    expect($rows[0]['reason'])->toBe('judging.not_a_judge_token');
    expect(JudgeScore::query()->count())->toBe(0);
})->with('judging every judge route');

it('answers 403 to a staff token', function (): void {
    $scene = JudgingWorld::scene();
    $tabulator = UserFactory::new()->tabulator()->createOne();

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $tabulator->createToken('staff', ['volunteer'])->plainTextToken)->assertForbidden();
    JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), $tabulator->createToken('staff', ['*'])->plainTextToken)->assertForbidden();
});

it('answers 404 for a round of another event and audits it', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $token = JudgingWorld::token($scene->seat());

    $response = JudgeApi::json($method, judgingRouteUrl($name, $other->roundId()), $token, judgingRouteBody($name));

    $response->assertNotFound()->assertHeader('Content-Type', 'application/problem+json');
    expect(JudgeApi::body($response)['type'])->toBe('https://sems.example/problems/not-found');
    expect(AuditRows::all('auth.denied')[0]['reason'])->toBe('judging.round_out_of_scope');
    expect(JudgeScore::query()->count())->toBe(0);
    expect(JudgeRoundLock::query()->count())->toBe(0);
})->with('judging round routes');

it('answers 404 for a round that does not exist, is not numeric or is not judged', function (): void {
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat());
    $informational = RoundFactory::new()->forEvent($scene->eventId)->inSequence(9)->informational()->createOne()->id;

    JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', 987654), $token)->assertNotFound();
    JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $informational), $token)->assertNotFound();
    JudgeApi::json('GET', '/api/v1/judge/rounds/abc', $token)->assertNotFound();
    JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $informational), $token)->assertNotFound();
});

it('answers 404 when the token is valid but the assignment was removed without revoking it', function (string $method, string $name): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = JudgingWorld::token($seat);
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    $response = JudgeApi::json($method, judgingRouteUrl($name, $scene->roundId()), $token, judgingRouteBody($name));

    $response->assertNotFound();
})->with('judging every judge route');

it('stops a token for good when the pin is reset', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $token = JudgingWorld::token($seat);

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)->assertOk();
    resolve(ResetJudgePinAction::class)->execute(JudgingWorld::organizer(), $seat->assignmentId);

    JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)->assertUnauthorized();
});

it('never lets one judge read or write the scores of another', function (): void {
    $scene = JudgingWorld::scene();
    $one = $scene->seat(0);
    $two = $scene->seat(1);
    JudgingFlow::save($two, $scene->roundId(), $scene->scoresPerEntry([1000, 2000, 3000]));
    $before = DB::table('judge_scores')->where('judge_assignment_id', $two->assignmentId)->orderBy('id')->get()->all();

    $read = JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), JudgingWorld::token($one));
    $write = JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), JudgingWorld::token($one), JudgeApi::payload(1, [
        ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9],
    ]));

    expect(JudgeApi::body($read)['scores'])->toBe([]);
    $write->assertOk();
    expect(DB::table('judge_scores')->where('judge_assignment_id', $two->assignmentId)->orderBy('id')->get()->all())->toEqual($before);
    expect(DB::table('judge_scores')->where('judge_assignment_id', $one->assignmentId)->count())->toBe(1);
});

it('keeps a judge token away from the volunteer endpoints', function (): void {
    $scene = JudgingWorld::scene();
    $token = JudgingWorld::token($scene->seat());

    JudgeApi::json('GET', route('api.volunteer.assignments', [], false), $token)->assertForbidden();
    JudgeApi::json('GET', route('api.volunteer.results.index', [], false), $token)->assertForbidden();
    JudgeApi::json('POST', route('api.me.password', [], false), $token, ['password' => 'x'])->assertForbidden();
});
