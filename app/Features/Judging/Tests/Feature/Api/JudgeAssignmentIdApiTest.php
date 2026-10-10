<?php

declare(strict_types=1);

use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Database\Factories\JudgeAssignmentFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @return TestResponse<Response>
 */
function judgingAssignmentIdLogin(string $handle, string $pin): TestResponse
{
    return JudgeApi::json('POST', JudgeApi::url('api.auth.judge.login'), null, ['handle' => $handle, 'pin' => $pin]);
}

it('puts the own assignment id in the judge object of the login response and nowhere else', function (): void {
    $scene = JudgingWorld::scene(judges: 3);
    $seat = $scene->seat(1);

    $response = judgingAssignmentIdLogin($seat->handle, $seat->pin);

    $response->assertOk();

    $body = JudgeApi::body($response);
    $text = (string) $response->getContent();

    expect(array_keys($body))->toBe(['token', 'expires_at', 'abilities', 'judge']);
    expect(array_keys(JudgeApi::arrayOf($body['judge'])))->toBe(['handle', 'name', 'assignment_id']);
    expect(JudgeApi::arrayOf($body['judge'])['assignment_id'])->toBe($seat->assignmentId);
    expect(JudgeApi::keyPaths($body))->toBe(['token', 'expires_at', 'abilities', 'judge', 'judge.handle', 'judge.name', 'judge.assignment_id']);
    expect(substr_count($text, 'assignment_id'))->toBe(1);

    foreach ([$scene->seat(0), $scene->seat(2)] as $stranger) {
        expect($stranger->assignmentId)->not->toBe($seat->assignmentId);
        expect($text)->not->toContain('"assignment_id":'.$stranger->assignmentId);
        expect($text)->not->toContain($stranger->handle);
    }
});

it('gives each judge only the own assignment id on the assignments endpoint', function (): void {
    $scene = JudgingWorld::scene(judges: 3);

    foreach ([0, 1, 2] as $position) {
        $seat = $scene->seat($position);
        $response = JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), JudgingWorld::token($seat));

        $response->assertOk();

        $body = JudgeApi::body($response);
        $text = (string) $response->getContent();

        expect(array_keys($body))->toBe(['assignment_id', 'event', 'rounds']);
        expect($body['assignment_id'])->toBe($seat->assignmentId);
        expect(substr_count($text, 'assignment_id'))->toBe(1);

        foreach ([0, 1, 2] as $other) {
            if ($other !== $position) {
                expect($text)->not->toContain('"assignment_id":'.$scene->seat($other)->assignmentId);
            }
        }
    }
});

it('keeps the assignment id out of the round, the saved scores and the lock', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seat = $scene->seat();
    $token = JudgingWorld::token($seat);
    $roundId = $scene->roundId();
    $responses = [
        JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $roundId), $token),
        JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $roundId), $token),
        JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $roundId), $token, JudgeApi::payload(1, [
            ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9],
        ])),
        JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $roundId), $token),
        JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $roundId), $token),
    ];

    foreach ($responses as $response) {
        $text = (string) $response->getContent();

        expect($text)->not->toContain('assignment_id');
        expect(JudgeApi::keyPaths($response->json()))->not->toContain('assignment_id');
    }
});

it('gives the assignment of the event the token is for when the judge sits on two events', function (): void {
    $first = JudgingWorld::scene(judges: 1, eventName: 'Hip-hop showdown');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Folk dance');
    $seat = $first->seat();
    $other = JudgeAssignmentFactory::new()->forSetup($second->setupId)->forJudge($seat->judgeId)->withPin('654321')->createOne();

    $firstLogin = judgingAssignmentIdLogin($seat->handle, $seat->pin);
    $firstBody = JudgeApi::body($firstLogin);

    expect($firstBody['abilities'])->toBe(["judge:event:{$first->eventId}"]);
    expect(JudgeApi::arrayOf($firstBody['judge'])['assignment_id'])->toBe($seat->assignmentId);

    $secondLogin = judgingAssignmentIdLogin($seat->handle, '654321');
    $secondBody = JudgeApi::body($secondLogin);
    $token = $secondBody['token'];

    expect($secondBody['abilities'])->toBe(["judge:event:{$second->eventId}"]);
    expect(JudgeApi::arrayOf($secondBody['judge'])['assignment_id'])->toBe($other->id);

    $assignments = JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), is_string($token) ? $token : null);

    expect(JudgeApi::body($assignments)['assignment_id'])->toBe($other->id);
    expect((string) $assignments->getContent())->not->toContain('"assignment_id":'.$seat->assignmentId);
});

it('exposes the id that authorises the private channel of the judge', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seat = $scene->seat(0);
    $stranger = $scene->seat(1);
    $seats = resolve(JudgeSeats::class);

    $login = judgingAssignmentIdLogin($seat->handle, $seat->pin);
    $body = JudgeApi::body($login);
    $token = $body['token'];
    $loginId = JudgeApi::arrayOf($body['judge'])['assignment_id'];
    $tokenJudgeId = PersonalAccessToken::findToken(is_string($token) ? $token : '')?->getAttribute('tokenable_id');
    $assignmentsId = JudgeApi::body(JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), is_string($token) ? $token : null))['assignment_id'];

    expect($tokenJudgeId)->toBe($seat->judgeId);
    expect($loginId)->toBe($assignmentsId);
    expect(is_int($loginId) ? $seats->eventIdOf($seat->judgeId, $loginId) : null)->toBe($scene->eventId);
    expect(is_int($assignmentsId) ? $seats->eventIdOf($seat->judgeId, $assignmentsId) : null)->toBe($scene->eventId);
    expect(is_int($loginId) ? $seats->eventIdOf($stranger->judgeId, $loginId) : 0)->toBeNull();
    expect($seats->eventIdOf($seat->judgeId, $stranger->assignmentId))->toBeNull();
});

it('exposes an id that no longer authorises once the seat is removed', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $seats = resolve(JudgeSeats::class);
    $assignmentId = JudgeApi::arrayOf(JudgeApi::body(judgingAssignmentIdLogin($seat->handle, $seat->pin))['judge'])['assignment_id'];

    expect($assignmentId)->toBe($seat->assignmentId);
    expect($seats->eventIdOf($seat->judgeId, $seat->assignmentId))->toBe($scene->eventId);

    DB::table('judge_assignments')->where('id', $seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    expect($seats->eventIdOf($seat->judgeId, $seat->assignmentId))->toBeNull();
});
