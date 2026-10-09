<?php

declare(strict_types=1);

namespace App\Features\Scoring\Tests\Support;

use App\Features\Scoring\DTOs\EventPointsInput;

final readonly class RankingCase
{
    /**
     * @param  list<array{int, int|null, int, string|null}>  $rows  Entry id, displayed rank, points in tenths, medal
     */
    public function __construct(
        public EventPointsInput $input,
        public array $rows,
    ) {}
}
