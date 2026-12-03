<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions\Engines;

use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Scoring\DTOs\PeriodTotalsData;
use App\Features\Scoring\DTOs\RoundSideData;

final readonly class ComputePeriodTotals
{
    /**
     * @param  list<int>  $first  The scores of side 1, one per period played
     * @param  list<int>  $second  The scores of side 2, one per period played
     */
    public function execute(MatchSettingsData $settings, bool $isDecidingMatch, array $first, array $second): PeriodTotalsData
    {
        $count = $settings->periodCountFor($isDecidingMatch);
        $label = mb_strtolower($settings->periodLabel ?? 'period');
        $played = count($first);

        if ($played !== count($second)) {
            return PeriodTotalsData::problem("Both sides need a score for every {$label} played.");
        }

        if (array_any([...$first, ...$second], static fn (int $score): bool => $score < 0 || $score > MatchSettingsData::MAX_PERIOD_SCORE)) {
            return PeriodTotalsData::problem('Each score must be from 0 to '.MatchSettingsData::MAX_PERIOD_SCORE.'.');
        }

        return $settings->periodWinnerRule === PeriodWinnerRule::MostPeriodsWon
            ? $this->byPeriodsWon($settings, $count, $label, $first, $second)
            : $this->byTotal($settings, $count, $label, $first, $second);
    }

    /**
     * @param  list<int>  $first
     * @param  list<int>  $second
     */
    private function byPeriodsWon(MatchSettingsData $settings, int $count, string $label, array $first, array $second): PeriodTotalsData
    {
        $majority = intdiv($count, 2) + 1;
        $won = [RoundSideData::FIRST => 0, RoundSideData::SECOND => 0];

        foreach ($first as $index => $score) {
            $isExtra = $index === $count && $settings->hasExtraPeriod() && $won[1] === $won[2];

            if (max($won) >= $majority || ($index >= $count && ! $isExtra)) {
                return PeriodTotalsData::problem("The match was already decided before {$label} ".($index + 1).'.');
            }

            if ($score === $second[$index]) {
                return PeriodTotalsData::problem(($isExtra ? $settings->extraPeriodLabel ?? 'The extra period' : ucfirst($label).' '.($index + 1)).' needs a winner.');
            }

            $won[$score > $second[$index] ? RoundSideData::FIRST : RoundSideData::SECOND]++;
        }

        $needsExtra = count($first) === $count && $won[1] === $won[2] && $settings->hasExtraPeriod();

        if ((max($won) < $majority && count($first) < $count) || $needsExtra) {
            return PeriodTotalsData::problem("Enter every {$label} played.");
        }

        return new PeriodTotalsData(null, $won[1], $won[2], $this->winner($won[1], $won[2]));
    }

    /**
     * @param  list<int>  $first
     * @param  list<int>  $second
     */
    private function byTotal(MatchSettingsData $settings, int $count, string $label, array $first, array $second): PeriodTotalsData
    {
        $played = count($first);
        $regular = [array_sum(array_slice($first, 0, $count)), array_sum(array_slice($second, 0, $count))];
        $allowsExtra = $settings->hasExtraPeriod() && $regular[0] === $regular[1];

        if ($played < $count || $played > $count + ($allowsExtra ? 1 : 0)) {
            return PeriodTotalsData::problem("Enter every {$label} played: {$count}".($allowsExtra ? ' or '.($count + 1) : '').'.');
        }

        if ($played > $count && $first[$count] === $second[$count]) {
            return PeriodTotalsData::problem(($settings->extraPeriodLabel ?? 'The extra period').' needs a winner.');
        }

        $totals = [array_sum($first), array_sum($second)];

        return new PeriodTotalsData(null, $totals[0], $totals[1], $this->winner($totals[0], $totals[1]));
    }

    private function winner(int $first, int $second): ?int
    {
        return match ($first <=> $second) {
            1 => RoundSideData::FIRST,
            -1 => RoundSideData::SECOND,
            default => null,
        };
    }
}
