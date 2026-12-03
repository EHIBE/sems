<?php

declare(strict_types=1);

namespace App\Features\Events\Tests\Support;

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;

final class EventInputs
{
    public static function event(
        int $editionId,
        int $categoryId,
        string $name = 'Basketball',
        ?int $id = null,
        ScoringFormat $format = ScoringFormat::RankPoints,
        bool $scored = true,
        bool $judged = false,
        ?int $releaseDelay = null,
        TiePolicy $tiePolicy = TiePolicy::Average,
        ForfeitPolicy $forfeitPolicy = ForfeitPolicy::CloseGap,
        RoundRule $roundRule = RoundRule::None,
        CompetitionFormat $competition = CompetitionFormat::FinalRankingOnly,
        bool $pageant = false,
        bool $openToPublic = true,
        bool $releasesResults = true,
        MatchSettingsData $match = new MatchSettingsData,
        bool $onePlacePerCollege = false,
    ): SaveEventData {
        return new SaveEventData(
            id: $id,
            editionId: $id === null ? $editionId : null,
            categoryId: $categoryId,
            name: $name,
            scoringFormat: $format,
            isScored: $scored,
            isJudged: $judged,
            tiePolicy: $tiePolicy,
            forfeitPolicy: $forfeitPolicy,
            roundRule: $roundRule,
            releaseDelayOverride: $releaseDelay,
            competitionFormat: $competition,
            isPageant: $pageant,
            isOpenToPublic: $openToPublic,
            releasesResults: $releasesResults,
            match: $match,
            isOnePlacePerCollege: $onePlacePerCollege,
        );
    }
}
