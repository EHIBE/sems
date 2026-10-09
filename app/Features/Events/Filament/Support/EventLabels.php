<?php

declare(strict_types=1);

namespace App\Features\Events\Filament\Support;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use BackedEnum;

final class EventLabels
{
    public static function scoringFormat(ScoringFormat $format): string
    {
        return match ($format) {
            ScoringFormat::RankPoints => 'Rank points',
            ScoringFormat::RoundRobin => 'Round robin',
            ScoringFormat::Rubric => 'Rubric',
        };
    }

    public static function tiePolicy(TiePolicy $policy): string
    {
        return match ($policy) {
            TiePolicy::Average => 'Average (tied entries share the mean)',
            TiePolicy::ShareHigher => 'Share higher (best rank points)',
            TiePolicy::ShareLower => 'Share lower (worst rank points)',
        };
    }

    public static function forfeitPolicy(ForfeitPolicy $policy): string
    {
        return match ($policy) {
            ForfeitPolicy::CloseGap => 'Close the gap',
            ForfeitPolicy::KeepRank => 'Keep the entered ranks',
        };
    }

    public static function roundRule(RoundRule $rule): string
    {
        return match ($rule) {
            RoundRule::None => 'None (final ranking entered directly)',
            RoundRule::LastRoundOnly => 'Last round only',
            RoundRule::SumOfRoundScores => 'Sum of round scores',
            RoundRule::WeightedRounds => 'Weighted rounds',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function scoringFormatOptions(): array
    {
        return self::options(ScoringFormat::cases(), self::scoringFormat(...));
    }

    /**
     * @return array<string, string>
     */
    public static function tiePolicyOptions(): array
    {
        return self::options(TiePolicy::cases(), self::tiePolicy(...));
    }

    /**
     * @return array<string, string>
     */
    public static function forfeitPolicyOptions(): array
    {
        return self::options(ForfeitPolicy::cases(), self::forfeitPolicy(...));
    }

    /**
     * @return array<string, string>
     */
    public static function roundRuleOptions(): array
    {
        return self::options(RoundRule::cases(), self::roundRule(...));
    }

    /**
     * @template T of BackedEnum
     *
     * @param  array<int, T>  $cases
     * @param  callable(T): string  $label
     * @return array<string, string>
     */
    private static function options(array $cases, callable $label): array
    {
        $options = [];

        foreach ($cases as $case) {
            $options[(string) $case->value] = $label($case);
        }

        return $options;
    }
}
