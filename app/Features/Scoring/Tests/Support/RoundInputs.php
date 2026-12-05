<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundKind;

final class RoundInputs
{
    /**
     * @param  list<int>  $entryOrder
     */
    public static function make(
        int $eventId = 7,
        string $name = 'Heat 1',
        int $sequence = 1,
        RoundKind $kind = RoundKind::Informational,
        array $entryOrder = [],
        ?int $id = null,
        ?int $weight = null,
    ): SaveRoundData {
        return new SaveRoundData($id, $eventId, $name, $sequence, $kind, $entryOrder, weight: $weight);
    }
}
