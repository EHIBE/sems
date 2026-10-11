<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\DTOs\SaveTieBreakRulesData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\TieRuleType;
use Carbon\CarbonImmutable;

final class Inputs
{
    public static function edition(
        ?int $id = null,
        string $name = 'Intramurals 2026',
        int $year = 2026,
        string $startsOn = '2026-12-12',
        string $endsOn = '2026-12-19',
        int $releaseDelayMinutes = 120,
        EditionKind $kind = EditionKind::Real,
    ): SaveEditionData {
        return new SaveEditionData(
            id: $id,
            name: $name,
            year: $year,
            startsOn: CarbonImmutable::parse($startsOn),
            endsOn: CarbonImmutable::parse($endsOn),
            releaseDelayMinutes: $releaseDelayMinutes,
            kind: $kind,
        );
    }

    public static function rehearsal(
        string $name = 'Training run',
        int $year = 2026,
        string $startsOn = '2026-11-28',
        string $endsOn = '2026-12-05',
        int $releaseDelayMinutes = 0,
    ): CreateRehearsalEditionData {
        return new CreateRehearsalEditionData(
            name: $name,
            year: $year,
            startsOn: CarbonImmutable::parse($startsOn),
            endsOn: CarbonImmutable::parse($endsOn),
            releaseDelayMinutes: $releaseDelayMinutes,
        );
    }

    /**
     * @param  array<int, TieBreakRuleData>  $rules
     */
    public static function tieBreakRules(int $editionId, array $rules): SaveTieBreakRulesData
    {
        return new SaveTieBreakRulesData($editionId, $rules);
    }

    public static function rule(int $position, TieRuleType $type, ?int $eventId = null, ?int $categoryId = null): TieBreakRuleData
    {
        return new TieBreakRuleData($position, $type, $eventId, $categoryId);
    }
}
