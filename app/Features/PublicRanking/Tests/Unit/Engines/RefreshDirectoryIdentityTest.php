<?php

declare(strict_types=1);

use App\Features\Directory\DTOs\TeamData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\PublicRanking\Actions\Engines\RefreshDirectoryIdentity;
use App\Features\PublicRanking\Tests\Support\FixtureStandings;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;

function blueHealthSciences(): TeamData
{
    return new TeamData(
        id: 5,
        code: 'HS',
        name: 'College of Health and Sciences',
        squadName: 'Blue Wolves',
        colorFill: '#1D4ED8',
        colorText: '#FFFFFF',
        colorOutline: null,
        logoPath: null,
    );
}

function releasedWithCorrection(): StandingsData
{
    return FixtureStandings::standings(
        [
            FixtureStandings::row('BC', 1, 100, gold: 1, scoreHundredths: 10000),
            FixtureStandings::row('CHS', 2, 80, silver: 1, tied: true, scoreHundredths: 8000),
        ],
        [FixtureStandings::event(
            'Basketball',
            'Sports',
            ['BC' => 1, 'CHS' => 2],
            FixtureStandings::at('2026-12-14 07:00:00'),
            corrected: true,
            previous: ['CHS' => 1, 'BC' => 2],
        )],
        OverallScoringMethod::Percentage,
    );
}

/**
 * @param  array<int, EventRankData>  $ranks
 * @return list<array{int, string}>
 */
function rankCodes(array $ranks): array
{
    return array_values(array_map(static fn (EventRankData $rank): array => [$rank->rank, $rank->teamCode], $ranks));
}

it('replaces the identity of each known team and keeps every number', function (): void {
    $released = releasedWithCorrection();

    $refreshed = new RefreshDirectoryIdentity()->execute($released, [5 => blueHealthSciences()], []);

    $health = $refreshed->rows[1];

    expect($health->teamId)->toBe(5)
        ->and($health->teamCode)->toBe('HS')
        ->and($health->teamName)->toBe('College of Health and Sciences')
        ->and($health->squadName)->toBe('Blue Wolves')
        ->and($health->colorFill)->toBe('#1D4ED8')
        ->and($health->colorText)->toBe('#FFFFFF')
        ->and($health->colorOutline)->toBeNull()
        ->and(array_map(static fn (StandingRowData $row): array => [$row->rank, $row->totalPointsTenths, $row->scoreHundredths, $row->gold, $row->silver, $row->tied], $refreshed->rows))
        ->toBe(array_map(static fn (StandingRowData $row): array => [$row->rank, $row->totalPointsTenths, $row->scoreHundredths, $row->gold, $row->silver, $row->tied], $released->rows))
        ->and($refreshed->rows[0])->toEqual($released->rows[0])
        ->and($refreshed->method)->toBe(OverallScoringMethod::Percentage)
        ->and($refreshed->inputsHash)->toBe($released->inputsHash)
        ->and($refreshed->computedAt)->toEqual($released->computedAt);
});

it('renames the team in the event ranks and in the ranks before a correction', function (): void {
    $refreshed = new RefreshDirectoryIdentity()->execute(releasedWithCorrection(), [5 => blueHealthSciences()], []);

    $event = $refreshed->events[0];

    expect(rankCodes($event->ranks))->toBe([[1, 'BC'], [2, 'HS']])
        ->and(rankCodes($event->previousRanks))->toBe([[1, 'HS'], [2, 'BC']])
        ->and($event->corrected)->toBeTrue()
        ->and($event->releasedAt?->toIso8601String())->toBe('2026-12-14T07:00:00+00:00')
        ->and($event->categoryName)->toBe('Sports');
});

it('returns the standings unchanged when no team or category is known', function (): void {
    $released = releasedWithCorrection();

    expect(new RefreshDirectoryIdentity()->execute($released, [], [99 => 'Athletics']))->toEqual($released);
});
