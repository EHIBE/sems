<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

enum RankingViolation: string
{
    case DuplicateEntry = 'duplicate_entry';
    case MissingRank = 'missing_rank';
    case InvalidRank = 'invalid_rank';
    case UnexpectedRank = 'unexpected_rank';
    case NotCompetitionRanking = 'not_competition_ranking';
}
