<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use Illuminate\Support\Facades\DB;

final class ScoringWorld
{
    public static function catalog(?int $currentEditionId = 1): FakeEventCatalog
    {
        $catalog = new FakeEventCatalog;
        $catalog->currentEditionId = $currentEditionId;

        app()->instance(EventCatalog::class, $catalog);

        return $catalog;
    }

    /**
     * @param  list<int>  $entryIds
     */
    public static function event(
        FakeEventCatalog $catalog,
        int $eventId = 1,
        array $entryIds = [],
        int $editionId = 1,
        ?string $name = null,
        bool $isTrashed = false,
        CompetitionFormat $format = CompetitionFormat::FinalRankingOnly,
        bool $isJudged = false,
        bool $isPageant = false,
        MatchSettingsData $match = new MatchSettingsData,
    ): EventData {
        $name ??= 'Event '.$eventId;

        self::insertRows($eventId, $editionId, $name, $isTrashed, $format);

        $event = new EventData(
            id: $eventId,
            editionId: $editionId,
            categoryId: 1,
            categoryName: 'Sports',
            name: $name,
            scoringFormat: ScoringFormat::RankPoints,
            isScored: true,
            isJudged: $isJudged,
            tiePolicy: TiePolicy::Average,
            forfeitPolicy: ForfeitPolicy::CloseGap,
            roundRule: RoundRule::None,
            releaseDelayOverride: null,
            officialVersionId: null,
            lockedAt: null,
            competitionFormat: $format,
            isPageant: $isPageant,
            match: $match,
        );

        $catalog->add($event, $entryIds, $isTrashed);

        return $event;
    }

    public static function resultVersion(int $eventId, ?int $roundId = null, int $versionNumber = 1): int
    {
        return DB::table('result_versions')->insertGetId([
            'event_id' => $eventId,
            'round_id' => $roundId,
            'version_number' => $versionNumber,
            'state' => 'submitted',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private static function insertRows(int $eventId, int $editionId, string $name, bool $isTrashed, CompetitionFormat $format): void
    {
        DB::table('editions')->insertOrIgnore([
            'id' => $editionId,
            'name' => 'Edition '.$editionId,
            'year' => 2026,
            'starts_on' => '2026-11-16',
            'ends_on' => '2026-11-20',
            'status' => 'draft',
            'kind' => 'rehearsal',
            'release_delay_minutes' => 120,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('categories')->insertOrIgnore([
            'id' => 1,
            'slug' => 'sports',
            'name' => 'Sports',
            'color_token' => 'green',
            'sort' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('events')->insert([
            'id' => $eventId,
            'edition_id' => $editionId,
            'category_id' => 1,
            'name' => $name,
            'scoring_format' => 'rank_points',
            'competition_format' => $format->value,
            'created_at' => now(),
            'updated_at' => now(),
            'deleted_at' => $isTrashed ? now() : null,
        ]);
    }
}
