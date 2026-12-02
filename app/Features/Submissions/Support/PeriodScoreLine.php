<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

final readonly class PeriodScoreLine
{
    /**
     * @param  array{code: string, total: int|null, periods: list<int>|null}  $first
     * @param  array{code: string, total: int|null, periods: list<int>|null}  $second
     * @return string|null The match score with each period, such as "CEAS 2 – 1 CBA · 25-20, 22-25, 15-13"; null when the match has no period scores
     */
    public static function of(array $first, array $second): ?string
    {
        if ($first['periods'] === null || $second['periods'] === null) {
            return null;
        }

        $periods = array_map(static fn (int $mine, ?int $theirs): string => $mine.'-'.($theirs ?? '?'), $first['periods'], array_pad($second['periods'], count($first['periods']), null));

        return $first['code'].' '.($first['total'] ?? '?').' – '.($second['total'] ?? '?').' '.$second['code'].' · '.implode(', ', $periods);
    }
}
