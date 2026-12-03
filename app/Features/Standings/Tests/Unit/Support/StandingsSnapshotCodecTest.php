<?php

declare(strict_types=1);

use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Standings\DTOs\AdditionInput;
use App\Features\Standings\DTOs\ComputeStandingsInput;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\DTOs\DeductionInput;
use App\Features\Standings\Exceptions\CorruptSnapshotException;
use App\Features\Standings\Support\StandingsSnapshotCodec;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\WorkedExamples;
use Carbon\CarbonImmutable;

function standingsCodecResult(): ComputeStandingsResult
{
    $events = WorkedExamples::exampleD();
    $events[] = Scene::event(
        4,
        [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
        releasedAt: CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC'),
        versionNumber: 2,
        corrected: true,
        previous: [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5],
    );

    $base = Scene::input($events);

    return Scene::engine()->execute(new ComputeStandingsInput($base->view, $base->teams, $base->events, $base->rules, [], $base->scoring, [new DeductionInput(1, 4, Scene::CEAT, 30), new DeductionInput(2, null, Scene::BC, 20, 1, '2026-12-12')], [new AdditionInput(1, Scene::SHS, null, '2026-12-13', 75), new AdditionInput(2, Scene::SHS, 4, '2026-12-12', 300)]));
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function standingsCodecRow(array $overrides = []): array
{
    return array_replace([
        'department_id' => 1,
        'department_code' => 'BC',
        'department_name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => null,
        'color_text' => null,
        'color_outline' => null,
        'rank' => 1,
        'total_points_tenths' => 100,
        'gold' => 1,
        'silver' => 0,
        'bronze' => 0,
        'events_counted' => 1,
        'forfeit_count' => 0,
        'tied' => false,
        'lines' => [standingsCodecLine()],
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function standingsCodecLine(array $overrides = []): array
{
    return array_replace([
        'event_id' => 1,
        'category_id' => 1,
        'event_name' => 'Basketball',
        'status' => 'competing',
        'displayed_rank' => 1,
        'points_tenths' => 100,
        'medal' => 'gold',
    ], $overrides);
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function standingsCodecEvent(array $overrides = []): array
{
    return array_replace([
        'event_id' => 1,
        'event_name' => 'Basketball',
        'category_name' => 'Sports',
        'version_id' => 10,
        'version_number' => 1,
        'corrected' => false,
        'released_at' => null,
        'ranks' => [['department_id' => 1, 'department_code' => 'BC', 'rank' => 1]],
        'previous_ranks' => [],
    ], $overrides);
}

/**
 * @param  list<array<string, mixed>>  $rows
 * @param  list<array<string, mixed>>  $events
 * @return array<string, mixed>
 */
function standingsCodecPayload(array $rows, array $events): array
{
    return ['schema_version' => 1, 'rows' => $rows, 'events' => $events];
}

it('turns a result into a versioned payload and back without losing anything', function (): void {
    $codec = new StandingsSnapshotCodec;
    $result = standingsCodecResult();

    $payload = $codec->encode($result);
    $stored = json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

    expect($payload['schema_version'])->toBe(StandingsSnapshotCodec::SCHEMA_VERSION);
    expect(is_array($stored))->toBeTrue();
    expect($codec->decode(is_array($stored) ? $stored : []))->toEqual($result);
});

it('stores the payload as plain json values only', function (): void {
    $encoded = json_encode((new StandingsSnapshotCodec)->encode(standingsCodecResult()), JSON_THROW_ON_ERROR);

    expect($encoded)->toContain('"released_at":"2026-12-14T06:00:00+00:00"');
    expect($encoded)->toContain('"status":"competing"');
    expect($encoded)->toContain('"medal":"gold"');
    expect($encoded)->toContain('"medal":null');
    expect($encoded)->toContain('"additions_tenths":375,"additions_by_day":[{"day":"2026-12-12","points_tenths":300},{"day":"2026-12-13","points_tenths":75}]');
    expect($encoded)->toContain('"category_deductions_by_day":[{"day":"2026-12-12","points_tenths":20}]');
    expect($encoded)->toContain('"category_deductions":[{"category_id":1,"points_tenths":20}]');
});

it('reads a valid hand-written payload', function (): void {
    $decoded = (new StandingsSnapshotCodec)->decode(standingsCodecPayload([standingsCodecRow()], [standingsCodecEvent(['released_at' => '2026-12-14T06:00:00+00:00'])]));

    expect($decoded->rows[0]->teamCode)->toBe('BC');
    expect($decoded->rows[0]->lines[0]->pointsTenths)->toBe(100);
    expect($decoded->rows[0]->lines[0]->deductedTenths)->toBe(0);
    expect($decoded->rows[0]->additionsTenths)->toBe(0);
    expect($decoded->rows[0]->additionsByDay)->toBe([]);
    expect($decoded->events[0]->releasedAt?->equalTo(CarbonImmutable::parse('2026-12-14 06:00:00', 'UTC')))->toBeTrue();
});

it('reads a version 1 payload as accumulated points', function (): void {
    $decoded = (new StandingsSnapshotCodec)->decode(standingsCodecPayload([standingsCodecRow()], []));

    expect($decoded->method)->toBe(OverallScoringMethod::Accumulated);
    expect($decoded->rows[0]->scoreHundredths)->toBeNull();
    expect($decoded->rows[0]->categoryScores)->toBe([]);
});

it('turns a percentage-based result into a version 2 payload and back without losing anything', function (): void {
    $codec = new StandingsSnapshotCodec;
    $result = Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage(WorkedExamples::weights(2500, 2500, 2500, 2500)));

    $payload = $codec->encode($result);
    $stored = json_decode(json_encode($payload, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);

    expect($payload['schema_version'])->toBe(StandingsSnapshotCodec::SCHEMA_VERSION);
    expect($payload['scoring_method'])->toBe('percentage');
    expect($codec->decode(is_array($stored) ? $stored : []))->toEqual($result);
});

it('writes version 3 rows and ranks under team keys', function (): void {
    $payload = (new StandingsSnapshotCodec)->encode(standingsCodecResult());
    $encoded = json_encode($payload, JSON_THROW_ON_ERROR);

    expect($payload['schema_version'])->toBe(3)
        ->and($encoded)->toContain('"team_id":', '"team_code":', '"team_name":', '"squad_name":')
        ->and($encoded)->not->toContain('department');
});

it('reads a version 2 payload stored under department keys', function (): void {
    $payload = ['schema_version' => 2, 'scoring_method' => 'accumulated', 'rows' => [standingsCodecRow(['score_hundredths' => null, 'category_scores' => []])], 'events' => [standingsCodecEvent()]];
    $decoded = (new StandingsSnapshotCodec)->decode($payload);

    expect($decoded->rows[0]->teamId)->toBe(1)
        ->and($decoded->rows[0]->teamName)->toBe('Business College')
        ->and($decoded->rows[0]->squadName)->toBe('Red Lions')
        ->and($decoded->events[0]->ranks[0]->teamCode)->toBe('BC');
});

it('refuses a version 2 payload without a scoring method', function (): void {
    $payload = ['schema_version' => 2, 'rows' => [], 'events' => []];

    expect(fn (): ComputeStandingsResult => (new StandingsSnapshotCodec)->decode($payload))->toThrow(CorruptSnapshotException::class, 'snapshot.scoring_method');
});

it('refuses a payload of a schema version it does not know', function (): void {
    $payload = standingsCodecPayload([], []);
    $payload['schema_version'] = 99;

    expect(fn (): ComputeStandingsResult => (new StandingsSnapshotCodec)->decode($payload))->toThrow(CorruptSnapshotException::class, 'schema version 99');
});

it('refuses a payload without a schema version', function (): void {
    expect(fn (): ComputeStandingsResult => (new StandingsSnapshotCodec)->decode(['rows' => [], 'events' => []]))->toThrow(CorruptSnapshotException::class, 'snapshot.schema_version');
});

it('names the damaged part of a payload', function (string $damage, string $path): void {
    $payload = match ($damage) {
        'rank' => standingsCodecPayload([standingsCodecRow(['rank' => 'first'])], []),
        'tied' => standingsCodecPayload([standingsCodecRow(['tied' => 1])], []),
        'code' => standingsCodecPayload([standingsCodecRow(), standingsCodecRow(['department_code' => null])], []),
        'lines' => standingsCodecPayload([standingsCodecRow(['lines' => 'none'])], []),
        'line' => standingsCodecPayload([standingsCodecRow(['lines' => ['no']])], []),
        'status' => standingsCodecPayload([standingsCodecRow(['lines' => [standingsCodecLine(['status' => 'lost'])]])], []),
        'medal' => standingsCodecPayload([standingsCodecRow(['lines' => [standingsCodecLine(['medal' => 'platinum'])]])], []),
        'deducted' => standingsCodecPayload([standingsCodecRow(['lines' => [standingsCodecLine(['deducted_tenths' => '3.0'])]])], []),
        'date' => standingsCodecPayload([], [standingsCodecEvent(['released_at' => 'not a date at all'])]),
        'ranks' => standingsCodecPayload([], [standingsCodecEvent(['ranks' => null])]),
        'rows' => ['schema_version' => StandingsSnapshotCodec::SCHEMA_VERSION, 'events' => []],
        default => throw new LogicException("Unknown damage {$damage}."),
    };

    expect(fn (): ComputeStandingsResult => (new StandingsSnapshotCodec)->decode($payload))->toThrow(CorruptSnapshotException::class, $path);
})->with([
    'a rank that is not a number' => ['rank', 'snapshot.rows[0].rank'],
    'a flag that is not a boolean' => ['tied', 'snapshot.rows[0].tied'],
    'a missing code' => ['code', 'snapshot.rows[1].department_code'],
    'lines that are not a list' => ['lines', 'snapshot.rows[0].lines'],
    'a line that is not an object' => ['line', 'snapshot.rows[0].lines[0]'],
    'a status that does not exist' => ['status', 'snapshot.rows[0].lines[0].status'],
    'a medal that does not exist' => ['medal', 'snapshot.rows[0].lines[0].medal'],
    'a deduction that is not a number' => ['deducted', 'snapshot.rows[0].lines[0].deducted_tenths'],
    'a release time that is not a date' => ['date', 'events.released_at'],
    'ranks that are not a list' => ['ranks', 'snapshot.events[0].ranks'],
    'no rows at all' => ['rows', 'snapshot.rows'],
]);
