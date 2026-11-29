<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

final readonly class BracketPlanData
{
    /**
     * @param  list<PlannedMatchData>  $matches  In play order, each source naming an earlier key
     */
    public function __construct(public array $matches) {}
}
