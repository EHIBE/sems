<?php

declare(strict_types=1);

namespace App\Features\Scoring\Contracts;

use App\Features\Scoring\DTOs\BracketPlanData;
use App\Features\Scoring\DTOs\BracketPlanInput;
use App\Features\Scoring\Exceptions\InvalidBracketException;

interface BracketPlanner
{
    /**
     * @throws InvalidBracketException When the seeding has fewer than 2 or more than 64 teams, or a team twice
     */
    public function execute(BracketPlanInput $input): BracketPlanData;
}
