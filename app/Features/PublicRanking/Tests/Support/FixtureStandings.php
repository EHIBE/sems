<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use App\Features\Directory\DTOs\CategoryData;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\DTOs\SnapshotInput;
use App\Features\Standings\DTOs\AwardeeData;
use App\Features\Standings\DTOs\EventRankData;
use App\Features\Standings\DTOs\StandingEventData;
use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use Carbon\CarbonImmutable;

final class FixtureStandings
{
    private const array TEAMS = [
        'BC' => [1, 'Business College', 'Red Lions', '#C8102E', '#FFFFFF', null],
        'CEAT' => [2, 'College of Engineering, Architecture, and Technology', 'Orange Foxes', '#F26B0F', '#000000', null],
        'CEAS' => [3, 'College of Education, Arts, and Sciences', 'Black Manta Rays', '#111111', '#FFFFFF', null],
        'SHS' => [4, 'Senior High School', 'Yellow Tamaraws', '#FFD400', '#000000', '#8A6D00'],
        'CHS' => [5, 'College of Health Sciences', 'White Wolves', '#FFFFFF', '#000000', '#6B7280'],
    ];

    public static function at(string $moment): CarbonImmutable
    {
        return CarbonImmutable::parse($moment, 'UTC');
    }

    public static function row(
        string $code,
        int $rank,
        int $tenths,
        int $gold = 0,
        int $silver = 0,
        int $bronze = 0,
        int $events = 1,
        bool $tied = false,
        ?int $scoreHundredths = null,
    ): StandingRowData {
        [$id, $name, $team, $fill, $text, $outline] = self::TEAMS[$code];

        return new StandingRowData(
            teamId: $id,
            teamCode: $code,
            teamName: $name,
            squadName: $team,
            colorFill: $fill,
            colorText: $text,
            colorOutline: $outline,
            rank: $rank,
            totalPointsTenths: $tenths,
            gold: $gold,
            silver: $silver,
            bronze: $bronze,
            eventsCounted: $events,
            forfeitCount: 0,
            tied: $tied,
            lines: [],
            scoreHundredths: $scoreHundredths,
        );
    }

    /**
     * @param  array<string, int>  $ranks  Rank of each team code, best first
     * @param  array<string, int>  $previous
     */
    public static function event(
        string $name,
        string $category,
        array $ranks,
        ?CarbonImmutable $releasedAt,
        bool $corrected = false,
        array $previous = [],
        int $eventId = 1,
    ): StandingEventData {
        return new StandingEventData(
            eventId: $eventId,
            eventName: $name,
            categoryName: $category,
            versionId: $eventId * 10,
            versionNumber: 1,
            corrected: $corrected,
            releasedAt: $releasedAt,
            ranks: self::ranks($ranks),
            previousRanks: self::ranks($previous),
        );
    }

    /**
     * @param  array<int, StandingRowData>  $rows
     * @param  array<int, StandingEventData>  $events
     */
    public static function standings(array $rows, array $events = [], OverallScoringMethod $method = OverallScoringMethod::Accumulated): StandingsData
    {
        return new StandingsData(
            editionId: 1,
            view: StandingView::Released,
            computedAt: CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'),
            inputsHash: str_repeat('a', 64),
            rows: $rows,
            events: $events,
            method: $method,
        );
    }

    public static function edition(EditionStatus $status = EditionStatus::Active): EditionData
    {
        return new EditionData(
            id: 1,
            name: 'NDDU Intramurals 2026',
            year: 2026,
            startsOn: CarbonImmutable::parse('2026-12-12', 'UTC'),
            endsOn: CarbonImmutable::parse('2026-12-19', 'UTC'),
            status: $status,
            kind: EditionKind::Real,
            releaseDelayMinutes: 120,
        );
    }

    /**
     * @param  list<AwardeeData>  $awards
     * @param  list<CategoryData>  $categories
     */
    public static function input(
        StandingsData $standings,
        string $generatedAt = '2026-12-14 08:05:00',
        int $version = 17,
        bool $final = false,
        int $recentLimit = 20,
        int $noteHours = 24,
        ?CurtainData $curtain = null,
        array $awards = [],
        array $categories = [],
    ): SnapshotInput {
        return new SnapshotInput(
            standings: $standings,
            edition: self::edition(),
            version: $version,
            generatedAt: CarbonImmutable::parse($generatedAt, 'UTC'),
            final: $final,
            recentLimit: $recentLimit,
            noteHours: $noteHours,
            timezone: 'Asia/Manila',
            tabulatorLabel: 'COA',
            curtain: $curtain,
            awards: $awards,
            categories: $categories,
        );
    }

    /**
     * @param  array<string, int>  $ranks
     * @return array<int, EventRankData>
     */
    private static function ranks(array $ranks): array
    {
        $result = [];

        foreach ($ranks as $code => $rank) {
            $result[] = new EventRankData(self::TEAMS[$code][0], $code, $rank);
        }

        return $result;
    }
}
