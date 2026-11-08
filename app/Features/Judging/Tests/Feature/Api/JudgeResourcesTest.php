<?php

declare(strict_types=1);

use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\Api\Resources\JudgeEventResource;
use App\Features\Judging\Api\Resources\JudgeLockResource;
use App\Features\Judging\Api\Resources\JudgeRoundResource;
use App\Features\Judging\Api\Resources\JudgeScoresResource;
use App\Features\Judging\Api\Resources\JudgeTokenResource;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\IssuedJudgeTokenData;
use App\Features\Judging\DTOs\JudgeEventData;
use App\Features\Judging\DTOs\JudgeLockData;
use App\Features\Judging\DTOs\JudgeRoundData;
use App\Features\Judging\DTOs\JudgeRoundSummaryData;
use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\RoundEntryData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Tests\Support\JudgeApi;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

const JUDGING_FORBIDDEN_KEYS = [
    'judge_id', 'judge_assignment_id', 'assignment_id', 'judge', 'handle', 'judges', 'rank', 'ranks', 'rank_sum', 'total', 'totals', 'total_thousandths',
    'numerator', 'denominator', 'tied', 'progress', 'locked_count', 'active_judge_count', 'locked_judges', 'state', 'version', 'versions',
    'verification', 'result', 'results', 'tabulation', 'tabulations', 'inputs_hash', 'output', 'raw_score', 'points', 'pin', 'pin_hash',
    'failed_attempts', 'locked_until', 'unlocked_by', 'unlock_reason', 'reason', 'user_id', 'email', 'password', 'path', 'disk',
];

/**
 * @return array<string, array{0: JsonResource, 1: list<string>}>
 */
function judgingSampleResources(): array
{
    $criterion = new CriterionData(3, 'Technique', 4000, 2);
    $entry = new RoundEntryData(31, 'BC', 'Business and Computing', 1);

    return [
        JudgeEventResource::class => [
            new JudgeEventResource(new JudgeEventData(42, 'Hiyas ng NDDU', [new JudgeRoundSummaryData(7, 'Talent Show', 1, false)], 77)),
            ['assignment_id', 'event', 'rounds'],
        ],
        JudgeRoundResource::class => [
            new JudgeRoundResource(new JudgeRoundData(7, 'Talent Show', [$entry], [$criterion], new ScaleData(0, 10000, 500), true, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))),
            ['id', 'name', 'entries', 'criteria', 'scale', 'lock'],
        ],
        JudgeScoresResource::class => [
            new JudgeScoresResource(new JudgeScoresData(2, false, [new ScoreInputData(31, 3, 8500)])),
            ['scores', 'revision', 'locked'],
        ],
        JudgeLockResource::class => [
            new JudgeLockResource(new JudgeLockData(1, CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'))),
            ['locked', 'revision', 'locked_at'],
        ],
        JudgeTokenResource::class => [
            new JudgeTokenResource(new IssuedJudgeTokenData('1|sems_secret', CarbonImmutable::parse('2026-12-14 16:00:00', 'UTC'), ['judge:event:42'], 'HYS-J03', 'Judge Reyes', 77)),
            ['token', 'expires_at', 'abilities', 'judge'],
        ],
    ];
}

/**
 * @return array<array-key, mixed>
 */
function judgingResourceArray(JsonResource $resource): array
{
    return JudgeApi::arrayOf($resource->toArray(Request::create('/')));
}

/**
 * @param  list<string>  $allowedPaths  The dotted key paths that may carry a key of the forbidden list
 * @return list<string> The dotted key paths of the payload that carry a forbidden key and are not allowed
 */
function judgingForbiddenPaths(mixed $payload, array $allowedPaths = []): array
{
    $found = [];

    foreach (JudgeApi::keyPaths($payload) as $path) {
        $segments = explode('.', $path);
        $key = array_pop($segments);

        if (in_array($key, JUDGING_FORBIDDEN_KEYS, true) && ! in_array($path, $allowedPaths, true)) {
            $found[] = $path;
        }
    }

    return $found;
}

it('has a sample for every judge resource so that none escapes the serialisation test', function (): void {
    $files = glob(dirname(__DIR__, 3).'/Api/Resources/*.php');
    $classes = array_map(static fn (string $file): string => 'App\\Features\\Judging\\Api\\Resources\\'.basename($file, '.php'), $files === false ? [] : $files);

    sort($classes);
    $samples = array_keys(judgingSampleResources());
    sort($samples);

    expect($samples)->toBe($classes);
});

it('serialises every judge resource to exactly its documented top level keys and no forbidden key', function (): void {
    $allowed = [
        JudgeEventResource::class => ['assignment_id'],
        JudgeTokenResource::class => ['judge', 'judge.handle', 'judge.assignment_id'],
    ];

    foreach (judgingSampleResources() as $class => [$resource, $expectedKeys]) {
        $array = judgingResourceArray($resource);

        expect(array_keys($array))->toBe($expectedKeys);
        expect(judgingForbiddenPaths($array, $allowed[$class] ?? []))->toBe([]);
    }
});

it('lets the key assignment_id appear only at the top level of the assignments and in the judge of the token', function (): void {
    expect(judgingForbiddenPaths(['assignment_id' => 1]))->toBe(['assignment_id']);
    expect(judgingForbiddenPaths(['assignment_id' => 1], ['assignment_id']))->toBe([]);
    expect(judgingForbiddenPaths(['lock' => ['assignment_id' => 1]], ['assignment_id']))->toBe(['lock.assignment_id']);
    expect(judgingForbiddenPaths(['rounds' => [['id' => 1, 'assignment_id' => 2]]], ['assignment_id']))->toBe(['rounds.assignment_id']);
    expect(judgingForbiddenPaths(['judge' => ['handle' => 'HYS-J01', 'assignment_id' => 1]], ['judge', 'judge.handle', 'judge.assignment_id']))->toBe([]);
    expect(judgingForbiddenPaths(['judge' => ['handle' => 'HYS-J01', 'judge_assignment_id' => 1]], ['judge', 'judge.handle', 'judge.assignment_id']))->toBe(['judge.judge_assignment_id']);

    foreach ([JudgeRoundResource::class, JudgeScoresResource::class, JudgeLockResource::class] as $class) {
        expect(JudgeApi::keyPaths(judgingResourceArray(judgingSampleResources()[$class][0])))->not->toContain('assignment_id');
    }
});

it('shows a judge only the own handle, name and assignment when the token is issued', function (): void {
    $token = judgingResourceArray(judgingSampleResources()[JudgeTokenResource::class][0]);

    expect(array_keys(JudgeApi::arrayOf($token['judge'])))->toBe(['handle', 'name', 'assignment_id']);
    expect(JudgeApi::arrayOf($token['judge'])['assignment_id'])->toBe(77);
    expect($token['expires_at'])->toBe('2026-12-15T00:00:00+08:00');
});

it('serialises the nested objects of a judge round as the documentation lists them', function (): void {
    $resources = judgingSampleResources();
    $round = judgingResourceArray($resources[JudgeRoundResource::class][0]);
    $scores = judgingResourceArray($resources[JudgeScoresResource::class][0]);

    expect(array_keys(JudgeApi::arrayOf(JudgeApi::arrayOf($round['entries'])[0])))->toBe(['id', 'department_code', 'department_name', 'order']);
    expect(array_keys(JudgeApi::arrayOf(JudgeApi::arrayOf($round['criteria'])[0])))->toBe(['id', 'name', 'weight']);
    expect(array_keys(JudgeApi::arrayOf($round['scale'])))->toBe(['min', 'max', 'step']);
    expect(array_keys(JudgeApi::arrayOf($round['lock'])))->toBe(['locked', 'locked_at']);
    expect(array_keys(JudgeApi::arrayOf(JudgeApi::arrayOf($scores['scores'])[0])))->toBe(['event_entry_id', 'criterion_id', 'value']);
});

it('never lets any judge endpoint show another judge, a rank, a total, progress or a verification state', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($scene->seat(1)->assignmentId, $scene->roundId(), 'The judge mixed up two entries.'));
    $token = JudgingWorld::token($scene->seat(0));
    $responses = [
        ['allowed' => ['assignment_id'], 'response' => JudgeApi::json('GET', JudgeApi::url('api.judge.assignments'), $token)],
        ['allowed' => [], 'response' => JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.show', $scene->roundId()), $token)],
        ['allowed' => [], 'response' => JudgeApi::json('GET', JudgeApi::url('api.judge.rounds.my-scores', $scene->roundId()), $token)],
        ['allowed' => [], 'response' => JudgeApi::json('POST', JudgeApi::url('api.judge.rounds.lock', $scene->roundId()), $token)],
        ['allowed' => [], 'response' => JudgeApi::json('PUT', JudgeApi::url('api.judge.rounds.scores.update', $scene->roundId()), $token, JudgeApi::payload(1, [
            ['event_entry_id' => $scene->entryIds[0], 'criterion_id' => $scene->criterionIds[0], 'value' => 9],
        ]))],
    ];

    foreach ($responses as ['allowed' => $allowed, 'response' => $response]) {
        $text = (string) $response->getContent();

        expect(judgingForbiddenPaths($response->json(), $allowed))->toBe([]);
        expect(substr_count($text, 'assignment_id'))->toBe($allowed === [] ? 0 : 1);

        foreach ([$scene->seat(1), $scene->seat(2)] as $stranger) {
            expect($text)->not->toContain('"assignment_id":'.$stranger->assignmentId);
        }

        foreach ([$scene->seat(1), $scene->seat(2)] as $stranger) {
            expect($text)->not->toContain($stranger->handle);
        }

        expect($text)->not->toContain('Judge 2');
        expect($text)->not->toContain('Judge 3');
        expect($text)->not->toContain('submitted');
        expect($text)->not->toContain('approved');
    }
});
