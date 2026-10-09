<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

enum ScoringFormat: string
{
    case RankPoints = 'rank_points';
    case RoundRobin = 'round_robin';
    case Rubric = 'rubric';
}
