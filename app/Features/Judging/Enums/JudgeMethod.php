<?php

declare(strict_types=1);

namespace App\Features\Judging\Enums;

enum JudgeMethod: string
{
    case Average = 'average';
    case TrimmedMean = 'trimmed_mean';
    case RankSum = 'rank_sum';
    case Unset = 'unset';

    public function isImplemented(): bool
    {
        return $this === self::Average;
    }
}
