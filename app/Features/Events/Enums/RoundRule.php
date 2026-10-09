<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

enum RoundRule: string
{
    case None = 'none';
    case LastRoundOnly = 'last_round_only';
    case SumOfRoundScores = 'sum_of_round_scores';
    case WeightedRounds = 'weighted_rounds';
}
