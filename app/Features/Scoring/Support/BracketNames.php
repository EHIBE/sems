<?php

declare(strict_types=1);

namespace App\Features\Scoring\Support;

final class BracketNames
{
    public static function knockout(string $prefix, int $roundsAfter, int $round, int $number, int $count): string
    {
        $stage = match ($roundsAfter) {
            0 => 'Final',
            1 => 'Semifinal',
            2 => 'Quarterfinal',
            default => 'Round '.$round,
        };

        return $prefix.self::numbered($stage, $number, $count, $roundsAfter > 2);
    }

    public static function losers(int $roundsAfter, int $round, int $number, int $count): string
    {
        $stage = match ($roundsAfter) {
            0 => 'Losers Final',
            1 => 'Losers Semifinal',
            default => 'Losers Round '.$round,
        };

        return self::numbered($stage, $number, $count, $roundsAfter > 1);
    }

    public static function league(int $round, int $number, int $count): string
    {
        return self::numbered('Round '.$round, $number, $count, true);
    }

    private static function numbered(string $stage, int $number, int $count, bool $isNumberedRound): string
    {
        if ($count === 1) {
            return $stage;
        }

        return $isNumberedRound ? $stage.', Match '.$number : $stage.' '.$number;
    }
}
