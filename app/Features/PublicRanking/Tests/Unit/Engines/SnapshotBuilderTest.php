<?php

declare(strict_types=1);

use App\Features\Directory\DTOs\CategoryData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\PublicRanking\Actions\Engines\SnapshotBuilder;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Enums\CurtainMode;
use App\Features\PublicRanking\Support\SnapshotJson;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\PublicRanking\Tests\Support\PayloadKeys;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use Carbon\CarbonImmutable;

it('builds the public document of docs/14 from released standings', function (): void {
    $standings = FixtureStandings::standings(
        [
            FixtureStandings::row('BC', 1, 270, gold: 2, silver: 1, events: 3),
            FixtureStandings::row('CEAT', 2, 263, gold: 1, silver: 2, events: 3),
        ],
        [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2, 'CEAS' => 3, 'SHS' => 4, 'CHS' => 5], FixtureStandings::at('2026-12-14 08:05:00'))],
    );

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));

    expect($payload)->toBe([
        'schema_version' => 2,
        'edition' => ['id' => 1, 'name' => 'NDDU Intramurals 2026', 'year' => 2026],
        'generated_at' => '2026-12-14T16:05:00+08:00',
        'version' => 17,
        'final' => false,
        'standings' => [
            [
                'rank' => 1,
                'team' => [
                    'code' => 'BC',
                    'name' => 'Business College',
                    'squad_name' => 'Red Lions',
                    'colors' => ['fill' => '#C8102E', 'text' => '#FFFFFF', 'outline' => null],
                    'logo' => null,
                ],
                'points' => 27.0,
                'gold' => 2,
                'silver' => 1,
                'bronze' => 0,
                'events_counted' => 3,
                'tied' => false,
            ],
            [
                'rank' => 2,
                'team' => [
                    'code' => 'CEAT',
                    'name' => 'College of Engineering, Architecture, and Technology',
                    'squad_name' => 'Orange Foxes',
                    'colors' => ['fill' => '#F26B0F', 'text' => '#000000', 'outline' => null],
                    'logo' => null,
                ],
                'points' => 26.3,
                'gold' => 1,
                'silver' => 2,
                'bronze' => 0,
                'events_counted' => 3,
                'tied' => false,
            ],
        ],
        'recent' => [
            [
                'event' => 'Basketball',
                'category' => 'Sports',
                'ranks' => [
                    ['rank' => 1, 'code' => 'BC'],
                    ['rank' => 2, 'code' => 'CEAT'],
                    ['rank' => 3, 'code' => 'CEAS'],
                    ['rank' => 4, 'code' => 'SHS'],
                    ['rank' => 5, 'code' => 'CHS'],
                ],
                'released_at' => '2026-12-14T16:05:00+08:00',
                'corrected' => false,
                'previous_ranks' => [],
            ],
        ],
        'history' => [
            ['day' => '2026-12-14', 'points' => [['code' => 'BC', 'points' => 0.0], ['code' => 'CEAT', 'points' => 0.0]]],
        ],
        'notes' => [],
    ]);
});

it('groups the released rankings by their Manila release day and leaves the history out of a percentage-based edition', function (): void {
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 15:59:00'), eventId: 1),
        FixtureStandings::event('Chess', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 16:01:00'), eventId: 2),
        FixtureStandings::event('Futsal', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-13 01:00:00'), eventId: 3),
    ];
    $accumulated = FixtureStandings::standings([FixtureStandings::row('BC', 1, 270)], $events);
    $percentage = FixtureStandings::standings([FixtureStandings::row('BC', 1, 270, scoreHundredths: 5000)], $events, OverallScoringMethod::Percentage);

    $input = FixtureStandings::input($accumulated, '2026-12-15 04:00:00');

    expect(array_column(new SnapshotBuilder()->execute($input)['history'], 'day'))->toBe(['2026-12-13', '2026-12-14', '2026-12-15']);
    expect(new SnapshotBuilder()->execute(FixtureStandings::input($percentage))['history'])->toBe([]);
});

it('writes points as a one decimal number taken from integer tenths', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('BC', 1, 270),
        FixtureStandings::row('CEAT', 2, 263),
        FixtureStandings::row('CEAS', 3, 5),
        FixtureStandings::row('SHS', 4, 0),
    ]);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));
    $json = new SnapshotJson()->encode($payload);

    expect(array_column($payload['standings'], 'points'))->toBe([27.0, 26.3, 0.5, 0.0]);
    expect($json)->toContain('"points":27.0');
    expect($json)->toContain('"points":26.3');
    expect($json)->toContain('"points":0.5');
    expect($json)->toContain('"points":0.0');
});

it('keeps the standing rows in the order the standings gave them', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('CEAT', 1, 100),
        FixtureStandings::row('BC', 2, 80),
        FixtureStandings::row('CHS', 3, 60),
    ]);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));

    expect(array_map(static fn (array $row): string => $row['team']['code'] ?? '', $payload['standings']))->toBe(['CEAT', 'BC', 'CHS']);
});

it('lists at most the recent limit, the most recently released first', function (): void {
    $events = [];

    foreach (range(1, 5) as $number) {
        $events[] = FixtureStandings::event('Event '.$number, 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-14 0'.$number.':00:00'), eventId: $number);
    }

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events), generatedAt: '2026-12-14 09:00:00', recentLimit: 3));

    expect(array_column($payload['recent'], 'event'))->toBe(['Event 5', 'Event 4', 'Event 3']);
});

it('lists nothing when the recent limit is zero', function (): void {
    $events = [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 08:00:00'))];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events), recentLimit: 0));

    expect($payload['recent'])->toBe([]);
});

it('leaves out a ranking without a release time or released after the generation time', function (): void {
    $events = [
        FixtureStandings::event('Released', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 08:00:00'), eventId: 1),
        FixtureStandings::event('Not released', 'Sports', ['BC' => 1], null, eventId: 2),
        FixtureStandings::event('Future', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 08:05:01'), eventId: 3),
        FixtureStandings::event('On time', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 08:05:00'), eventId: 4),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events), generatedAt: '2026-12-14 08:05:00'));

    expect(array_column($payload['recent'], 'event'))->toBe(['On time', 'Released']);
});

it('keeps the previous ranks of a correction only while it is less than the note window old', function (int $ageSeconds, bool $shown): void {
    $generatedAt = FixtureStandings::at('2026-12-15 08:00:00');
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['CEAT' => 1, 'BC' => 2], $generatedAt->subSeconds($ageSeconds), corrected: true, previous: ['BC' => 1, 'CEAT' => 2]),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events), generatedAt: '2026-12-15 08:00:00'));

    expect($payload['recent'][0]['corrected'])->toBeTrue();
    expect($payload['recent'][0]['previous_ranks'])->toBe($shown ? [['rank' => 1, 'code' => 'BC'], ['rank' => 2, 'code' => 'CEAT']] : []);
})->with([
    'just released' => [0, true],
    'a second short of the window' => [86399, true],
    'exactly the window' => [86400, false],
    'a day and a half' => [129600, false],
]);

it('honours a different note window', function (): void {
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['CEAT' => 1, 'BC' => 2], FixtureStandings::at('2026-12-14 08:00:00'), corrected: true, previous: ['BC' => 1, 'CEAT' => 2]),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events), generatedAt: '2026-12-14 09:00:00', noteHours: 1));

    expect($payload['recent'][0]['previous_ranks'])->toBe([]);
});

it('does not show previous ranks for a ranking that is not a correction', function (): void {
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-14 08:00:00'), corrected: false, previous: ['CEAT' => 1, 'BC' => 2]),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events)));

    expect($payload['recent'][0]['corrected'])->toBeFalse();
    expect($payload['recent'][0]['previous_ranks'])->toBe([]);
});

it('shows a correction without previous ranks as corrected with an empty note', function (): void {
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-14 08:00:00'), corrected: true),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([], $events)));

    expect($payload['recent'][0]['corrected'])->toBeTrue();
    expect($payload['recent'][0]['previous_ranks'])->toBe([]);
});

it('adds one note for each tied group and none when nothing is tied', function (): void {
    $tied = FixtureStandings::standings([
        FixtureStandings::row('CEAS', 1, 300),
        FixtureStandings::row('BC', 2, 200, tied: true),
        FixtureStandings::row('CEAT', 2, 200, tied: true),
        FixtureStandings::row('SHS', 4, 100, tied: true),
        FixtureStandings::row('CHS', 4, 100, tied: true),
    ]);
    $clear = FixtureStandings::standings([FixtureStandings::row('BC', 1, 300), FixtureStandings::row('CEAT', 2, 200)]);

    $builder = new SnapshotBuilder;

    expect($builder->execute(FixtureStandings::input($tied))['notes'])->toBe([
        'BC and CEAT are tied on points and every tie-break rule. COA will decide.',
        'SHS and CHS are tied on points and every tie-break rule. COA will decide.',
    ]);
    expect($builder->execute(FixtureStandings::input($clear))['notes'])->toBe([]);
});

it('names three tied teams with a comma and an and', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('BC', 1, 200, tied: true),
        FixtureStandings::row('CEAT', 1, 200, tied: true),
        FixtureStandings::row('CEAS', 1, 200, tied: true),
    ]);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));

    expect($payload['notes'])->toBe(['BC, CEAT and CEAS are tied on points and every tie-break rule. COA will decide.']);
});

it('marks tied rows in the standings', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('BC', 1, 200, tied: true),
        FixtureStandings::row('CEAT', 1, 200, tied: true),
        FixtureStandings::row('CHS', 3, 100),
    ]);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));

    expect(array_column($payload['standings'], 'tied'))->toBe([true, true, false]);
});

it('builds an empty document before anything counts', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([]), version: 1));

    expect($payload['standings'])->toBe([]);
    expect($payload['recent'])->toBe([]);
    expect($payload['notes'])->toBe([]);
    expect($payload['version'])->toBe(1);
});

it('carries the final flag of a closed edition', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([]), final: true));

    expect($payload['final'])->toBeTrue();
});

it('gives the same document for the same input', function (): void {
    $input = FixtureStandings::input(FixtureStandings::standings(
        [FixtureStandings::row('BC', 1, 270, tied: true), FixtureStandings::row('CEAT', 1, 270, tied: true)],
        [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-14 08:00:00'))],
    ));

    $builder = new SnapshotBuilder;

    expect($builder->execute($input))->toBe($builder->execute($input));
});

it('shows finalized deductions only as the adjusted points and history, never as a deduction or a reason', function (): void {
    $events = [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 02:00:00'), eventId: 1)];
    $base = FixtureStandings::row('BC', 1, 70, gold: 1);
    $row = new StandingRowData(
        teamId: $base->teamId,
        teamCode: $base->teamCode,
        teamName: $base->teamName,
        squadName: $base->squadName,
        colorFill: $base->colorFill,
        colorText: $base->colorText,
        colorOutline: $base->colorOutline,
        rank: 1,
        totalPointsTenths: 70,
        gold: 1,
        silver: 0,
        bronze: 0,
        eventsCounted: 1,
        forfeitCount: 0,
        tied: false,
        lines: [new EventPointsLineData(1, 1, 'Basketball', EntryStatus::Competing, 1, 100, Medal::Gold, 30)],
    );

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([$row], $events)));
    $json = new SnapshotJson()->encode($payload);

    expect($payload['standings'][0]['points'])->toBe(7.0)
        ->and($payload['history'][0]['points'])->toBe([['code' => 'BC', 'points' => 7.0]])
        ->and(PayloadKeys::violations($payload))->toBe([])
        ->and($json)->not->toContain('deduct')
        ->and($json)->not->toContain('reason');
});

/**
 * @param  array<string, int>  $byDay
 */
function rowWithAdditions(StandingRowData $row, array $byDay, int $eventTenths): StandingRowData
{
    return new StandingRowData(
        teamId: $row->teamId,
        teamCode: $row->teamCode,
        teamName: $row->teamName,
        squadName: $row->squadName,
        colorFill: $row->colorFill,
        colorText: $row->colorText,
        colorOutline: $row->colorOutline,
        rank: $row->rank,
        totalPointsTenths: $row->totalPointsTenths,
        gold: $row->gold,
        silver: $row->silver,
        bronze: $row->bronze,
        eventsCounted: 1,
        forfeitCount: 0,
        tied: false,
        lines: [new EventPointsLineData(1, 1, 'Basketball', EntryStatus::Competing, $row->rank, $eventTenths, null)],
        additionsTenths: array_sum($byDay),
        additionsByDay: $byDay,
    );
}

it('adds each released addition to the history on its awarded day and shows totals only, never a title or a place', function (): void {
    $events = [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-13 02:00:00'), eventId: 1)];
    $bc = FixtureStandings::row('BC', 1, 100 + 300 + 75, gold: 1);
    $ceat = FixtureStandings::row('CEAT', 2, 80 + 300, silver: 1);
    $rows = [
        rowWithAdditions($bc, ['2026-12-12' => 300, '2026-12-14' => 75], 100),
        rowWithAdditions($ceat, ['2026-12-12' => 300], 80),
    ];

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings($rows, $events)));
    $json = new SnapshotJson()->encode($payload);

    expect($payload['standings'][0]['points'])->toBe(47.5)
        ->and($payload['history'])->toBe([
            ['day' => '2026-12-12', 'points' => [['code' => 'BC', 'points' => 30.0], ['code' => 'CEAT', 'points' => 30.0]]],
            ['day' => '2026-12-13', 'points' => [['code' => 'BC', 'points' => 40.0], ['code' => 'CEAT', 'points' => 38.0]]],
            ['day' => '2026-12-14', 'points' => [['code' => 'BC', 'points' => 47.5], ['code' => 'CEAT', 'points' => 38.0]]],
        ])
        ->and(PayloadKeys::violations($payload))->toBe([])
        ->and($json)->not->toContain('addition')
        ->and($json)->not->toContain('place');
});

it('leaves an addition awarded after the generation day out of the history', function (): void {
    $row = new StandingRowData(
        teamId: 1,
        teamCode: 'BC',
        teamName: 'Business College',
        squadName: 'Red Lions',
        colorFill: null,
        colorText: null,
        colorOutline: null,
        rank: 1,
        totalPointsTenths: 75,
        gold: 0,
        silver: 0,
        bronze: 0,
        eventsCounted: 0,
        forfeitCount: 0,
        tied: false,
        lines: [],
        additionsTenths: 75,
        additionsByDay: ['2026-12-15' => 75],
    );

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([$row])));

    expect($payload['history'])->toBe([]);
});

it('puts only allow listed keys in the document', function (): void {
    $events = [
        FixtureStandings::event('Basketball', 'Sports', ['CEAT' => 1, 'BC' => 2], FixtureStandings::at('2026-12-14 08:00:00'), corrected: true, previous: ['BC' => 1, 'CEAT' => 2]),
    ];
    $standings = FixtureStandings::standings([
        FixtureStandings::row('BC', 1, 270, gold: 1, tied: true),
        FixtureStandings::row('CEAT', 1, 270, silver: 1, tied: true),
    ], $events);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));

    expect(PayloadKeys::violations($payload))->toBe([]);
    expect(array_keys($payload))->toBe(['schema_version', 'edition', 'generated_at', 'version', 'final', 'standings', 'recent', 'history', 'notes']);
});

it('leaves every internal id out of the document except the id of the edition', function (): void {
    $events = [FixtureStandings::event('Basketball', 'Sports', ['BC' => 1, 'CEAT' => 2], FixtureStandings::at('2026-12-14 08:00:00'), eventId: 4242)];
    $standings = FixtureStandings::standings([FixtureStandings::row('BC', 1, 270)], $events);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));
    $json = new SnapshotJson()->encode($payload);

    expect($payload['edition']['id'])->toBe(FixtureStandings::edition()->id);
    expect($json)->not->toContain('4242');
    expect($json)->not->toContain('team_id');
    expect($json)->not->toContain('event_id');
    expect($json)->not->toContain('version_id');
    expect($json)->not->toContain('inputs_hash');
    expect(PayloadKeys::violations($payload))->toBe([]);
});

it('does not touch the events it is given', function (): void {
    $event = FixtureStandings::event('Basketball', 'Sports', ['BC' => 1], FixtureStandings::at('2026-12-14 08:00:00'));
    $input = FixtureStandings::input(FixtureStandings::standings([], [$event]));

    new SnapshotBuilder()->execute($input);

    expect($input->standings->events[0])->toBeInstanceOf(StandingEventData::class);
    expect($input->standings->events[0]->eventName)->toBe('Basketball');
});

it('is a pure function: no clock, randomness, facade, container or database in its source', function (): void {
    $source = file_get_contents(dirname(__DIR__, 3).'/Actions/Engines/SnapshotBuilder.php');

    expect($source)->toBeString();
    expect(preg_match('/\b(now|today|time|microtime|date|rand|mt_rand|random_int|shuffle|array_rand|str_shuffle|uniqid|app|resolve|config|env)\s*\(/', (string) $source))->toBe(0);
    expect(preg_match('/Illuminate\\\\|Carbon\\\\|Facades|DB::|Clock/', (string) $source))->toBe(0);
});

it('adds the scoring method and each overall score for a percentage-based edition', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('CEAS', 1, 3280, scoreHundredths: 5000),
        FixtureStandings::row('BC', 2, 5540, scoreHundredths: 4375),
        FixtureStandings::row('CEAT', 3, 5000, tied: true, scoreHundredths: 0),
        FixtureStandings::row('CHS', 3, 0, tied: true, scoreHundredths: 0),
    ], method: OverallScoringMethod::Percentage);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings));
    $json = new SnapshotJson()->encode($payload);

    expect($payload['scoring_method'] ?? null)->toBe('percentage')
        ->and(array_column($payload['standings'], 'score_percent'))->toBe([50.0, 43.75, 0.0, 0.0])
        ->and(array_column($payload['standings'], 'points'))->toBe([328.0, 554.0, 500.0, 0.0])
        ->and($payload['notes'])->toBe(['CEAT and CHS are tied on the overall score and every tie-break rule. COA will decide.'])
        ->and(PayloadKeys::violations($payload))->toBe([]);
    expect($json)->toContain('"score_percent":50.0')
        ->and($json)->toContain('"score_percent":43.75');
});

it('leaves the scoring method and overall scores out of an accumulated points document', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([FixtureStandings::row('BC', 1, 270)])));

    expect($payload)->not->toHaveKey('scoring_method')
        ->and($payload['standings'][0])->not->toHaveKey('score_percent');
});

function curtainStandings(): StandingsData
{
    return FixtureStandings::standings(
        [
            FixtureStandings::row('CEAS', 1, 300, gold: 2, events: 3),
            FixtureStandings::row('BC', 2, 200, events: 2, tied: true),
            FixtureStandings::row('CEAT', 2, 200, gold: 1, events: 2, tied: true),
        ],
        [
            FixtureStandings::event('Basketball', 'Sports', ['CEAS' => 1, 'BC' => 2], FixtureStandings::at('2026-12-13 08:00:00')),
            FixtureStandings::event('Dance', 'Culture', ['CEAT' => 1, 'CEAS' => 2], FixtureStandings::at('2026-12-14 08:00:00')),
        ],
    );
}

it('hides the standings, the race chart and the tie notes behind a curtain and keeps the recent results', function (): void {
    $curtain = new CurtainData(CurtainMode::Curtain, 'Results at the closing programme', "Covered Court 1\nat 16:00", CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'));

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), curtain: $curtain));

    expect(array_keys($payload))->toBe(['schema_version', 'edition', 'generated_at', 'version', 'final', 'standings', 'recent', 'history', 'notes', 'curtain'])
        ->and($payload['standings'])->toBe([])
        ->and($payload['history'])->toBe([])
        ->and($payload['notes'])->toBe([])
        ->and(array_column($payload['recent'], 'event'))->toBe(['Dance', 'Basketball'])
        ->and($payload['curtain'] ?? null)->toBe([
            'mode' => 'curtain',
            'headline' => 'Results at the closing programme',
            'message' => "Covered Court 1\nat 16:00",
            'reveal_at' => '2026-12-14T16:00:00+08:00',
        ])
        ->and(PayloadKeys::violations($payload))->toBe([]);
});

it('keeps ranks and points but no team identity in anonymous standings', function (): void {
    $curtain = new CurtainData(CurtainMode::Anonymous, 'Who leads?');

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), curtain: $curtain));
    $standings = new SnapshotJson()->encode(['standings' => $payload['standings']]);

    expect($payload['standings'])->toHaveCount(3)
        ->and(array_keys($payload['standings'][0]))->toBe(['rank', 'team', 'points', 'gold', 'silver', 'bronze', 'events_counted', 'tied'])
        ->and(array_map(fn (array $line): mixed => $line['team'], $payload['standings']))->toBe([null, null, null])
        ->and(array_column($payload['standings'], 'points'))->toBe([30.0, 20.0, 20.0])
        ->and($payload['history'])->toBe([])
        ->and($payload['notes'])->toBe([])
        ->and($payload['curtain'] ?? null)->toBe(['mode' => 'anonymous', 'headline' => 'Who leads?', 'message' => null, 'reveal_at' => null])
        ->and(PayloadKeys::violations($payload))->toBe([]);

    foreach (['BC', 'CEAT', 'CEAS', 'Red Lions', 'Business College', '#C8102E'] as $identity) {
        expect($standings)->not->toContain($identity);
    }
});

it('orders tied anonymous rows by their numbers, never by team code', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), curtain: new CurtainData(CurtainMode::Anonymous, 'Who leads?')));

    expect(array_column($payload['standings'], 'rank'))->toBe([1, 2, 2])
        ->and(array_column($payload['standings'], 'gold'))->toBe([2, 1, 0]);
});

it('keeps the overall score in anonymous standings of a percentage-based edition', function (): void {
    $standings = FixtureStandings::standings([
        FixtureStandings::row('CEAS', 1, 3280, scoreHundredths: 5000),
        FixtureStandings::row('BC', 2, 5540, scoreHundredths: 4375),
    ], method: OverallScoringMethod::Percentage);

    $payload = new SnapshotBuilder()->execute(FixtureStandings::input($standings, curtain: new CurtainData(CurtainMode::Anonymous, 'Who leads?')));

    expect($payload['scoring_method'] ?? null)->toBe('percentage')
        ->and(array_column($payload['standings'], 'score_percent'))->toBe([50.0, 43.75])
        ->and(array_map(fn (array $line): mixed => $line['team'], $payload['standings']))->toBe([null, null]);
});

/**
 * @return list<AwardeeData>
 */
function snapshotAwardees(): array
{
    return [
        new AwardeeData('Best Speaker', 'Debate', 2, ['<b>Maria</b> Santos', 'Ana Reyes'], 0, '2026-12-14'),
        new AwardeeData('Best Debater', 'Debate', 1, ['Juan Dela Cruz'], 750, '2026-12-13'),
        new AwardeeData('Best Float', 'Parade', 1, [], 0, '2026-12-12'),
    ];
}

it('lists the finalized awardees after the recent results with the team code and the points', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), awards: snapshotAwardees()));

    expect(array_keys($payload))->toBe(['schema_version', 'edition', 'generated_at', 'version', 'final', 'standings', 'recent', 'awards', 'history', 'notes'])
        ->and($payload['awards'] ?? null)->toBe([
            ['award' => 'Best Speaker', 'event' => 'Debate', 'code' => 'CEAT', 'name' => '<b>Maria</b> Santos, Ana Reyes', 'points' => 0.0, 'awarded_on' => '2026-12-14'],
            ['award' => 'Best Debater', 'event' => 'Debate', 'code' => 'BC', 'name' => 'Juan Dela Cruz', 'points' => 75.0, 'awarded_on' => '2026-12-13'],
            ['award' => 'Best Float', 'event' => 'Parade', 'code' => 'BC', 'name' => null, 'points' => 0.0, 'awarded_on' => '2026-12-12'],
        ])
        ->and(PayloadKeys::violations($payload))->toBe([]);
});

it('leaves the awards key out while there is no awardee, so the document is as before', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings()));

    expect($payload)->not->toHaveKey('awards');
});

it('hides every awardee behind the curtain and every team behind the anonymous mode', function (): void {
    $curtained = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), curtain: new CurtainData(CurtainMode::Curtain, 'Results at the closing programme'), awards: snapshotAwardees()));
    $anonymous = new SnapshotBuilder()->execute(FixtureStandings::input(curtainStandings(), curtain: new CurtainData(CurtainMode::Anonymous, 'Who leads?'), awards: snapshotAwardees()));

    expect($curtained)->not->toHaveKey('awards')
        ->and(new SnapshotJson()->encode($curtained))->not->toContain('Juan Dela Cruz')
        ->and(array_column($anonymous['awards'] ?? [], 'code'))->toBe([null, null, null])
        ->and(array_column($anonymous['awards'] ?? [], 'name'))->toBe(['<b>Maria</b> Santos, Ana Reyes', 'Juan Dela Cruz', null])
        ->and(PayloadKeys::violations($anonymous))->toBe([]);
});

/**
 * @param  list<array{int, int, int, Medal|null}>  $lines  Event id, category id, points in tenths and medal of each line
 * @param  array<int, int>  $categoryDeductions
 */
function snapshotCategoryRow(string $code, int $rank, array $lines, array $categoryDeductions = []): StandingRowData
{
    $row = FixtureStandings::row($code, $rank, 0);

    return new StandingRowData(
        teamId: $row->teamId,
        teamCode: $row->teamCode,
        teamName: $row->teamName,
        squadName: $row->squadName,
        colorFill: $row->colorFill,
        colorText: $row->colorText,
        colorOutline: $row->colorOutline,
        rank: $rank,
        totalPointsTenths: array_sum(array_column($lines, 2)) - array_sum($categoryDeductions),
        gold: 0,
        silver: 0,
        bronze: 0,
        eventsCounted: count($lines),
        forfeitCount: 0,
        tied: false,
        lines: array_map(static fn (array $line): EventPointsLineData => new EventPointsLineData($line[0], $line[1], 'Event '.$line[0], EntryStatus::Competing, 1, $line[2], $line[3]), $lines),
        categoryDeductions: $categoryDeductions,
    );
}

/**
 * @return list<CategoryData>
 */
function snapshotCategories(): array
{
    return [
        new CategoryData(3, 'socio-cultural', 'Socio-Cultural', 'pink', 3),
        new CategoryData(1, 'sports', 'Sports', 'green', 1),
        new CategoryData(2, 'academic', 'Academic', 'blue', 2),
    ];
}

function categoryStandings(): StandingsData
{
    return FixtureStandings::standings([
        snapshotCategoryRow('BC', 1, [[1, 1, 100, Medal::Gold], [3, 3, 80, Medal::Silver]], [3 => 20]),
        snapshotCategoryRow('CEAT', 2, [[1, 1, 80, Medal::Silver], [3, 3, 100, Medal::Gold]]),
        snapshotCategoryRow('CEAS', 3, [[1, 1, 60, Medal::Bronze]]),
    ]);
}

it('ranks each counted category in its sort order when the organizer shows the filter', function (): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(categoryStandings(), categories: snapshotCategories()));

    expect($payload['categories'] ?? null)->toBe([
        ['name' => 'Sports', 'color' => 'green', 'rows' => [
            ['code' => 'BC', 'points' => 10.0, 'rank' => 1, 'tied' => false],
            ['code' => 'CEAT', 'points' => 8.0, 'rank' => 2, 'tied' => false],
            ['code' => 'CEAS', 'points' => 6.0, 'rank' => 3, 'tied' => false],
        ]],
        ['name' => 'Socio-Cultural', 'color' => 'pink', 'rows' => [
            ['code' => 'CEAT', 'points' => 10.0, 'rank' => 1, 'tied' => false],
            ['code' => 'BC', 'points' => 6.0, 'rank' => 2, 'tied' => false],
            ['code' => 'CEAS', 'points' => 0.0, 'rank' => 3, 'tied' => false],
        ]],
    ])
        ->and(array_keys($payload))->toBe(['schema_version', 'edition', 'generated_at', 'version', 'final', 'standings', 'recent', 'categories', 'history', 'notes'])
        ->and(PayloadKeys::violations($payload))->toBe([])
        ->and($payload['schema_version'])->toBe(2);
});

it('leaves the categories key out while the filter is off or no category has a counted event', function (): void {
    $off = new SnapshotBuilder()->execute(FixtureStandings::input(categoryStandings()));
    $nothingCounted = new SnapshotBuilder()->execute(FixtureStandings::input(FixtureStandings::standings([FixtureStandings::row('BC', 1, 0)]), categories: snapshotCategories()));

    expect($off)->not->toHaveKey('categories')
        ->and($nothingCounted)->not->toHaveKey('categories');
});

it('never writes the categories behind a curtain, whatever the setting', function (CurtainMode $mode): void {
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(categoryStandings(), curtain: new CurtainData($mode, 'Results at the closing programme'), categories: snapshotCategories()));

    expect($payload)->not->toHaveKey('categories');
})->with(CurtainMode::cases());

it('escapes nothing itself and passes a hostile category name as plain data', function (): void {
    $hostile = [new CategoryData(1, 'sports', '<img src=x onerror=alert(1)>', 'green', 1)];
    $payload = new SnapshotBuilder()->execute(FixtureStandings::input(categoryStandings(), categories: $hostile));

    expect($payload['categories'][0]['name'] ?? null)->toBe('<img src=x onerror=alert(1)>');
});
