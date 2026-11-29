<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use BackedEnum;
use Filament\Support\Contracts\HasLabel;

final class EventLabels
{
    public static function scoringFormat(ScoringFormat $format): string
    {
        return $format->getLabel();
    }

    public static function tiePolicy(TiePolicy $policy): string
    {
        return $policy->getLabel();
    }

    public static function forfeitPolicy(ForfeitPolicy $policy): string
    {
        return $policy->getLabel();
    }

    public static function roundRule(RoundRule $rule): string
    {
        return $rule->getLabel();
    }

    /**
     * @return array<string, string>
     */
    public static function scoringFormatOptions(?ScoringFormat $current = null): array
    {
        return self::options(array_values(array_filter(
            ScoringFormat::cases(),
            static fn (ScoringFormat $format): bool => $format !== ScoringFormat::RoundRobin || $current === ScoringFormat::RoundRobin,
        )));
    }

    /**
     * @return array<string, string>
     */
    public static function tiePolicyOptions(): array
    {
        return self::options(TiePolicy::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function forfeitPolicyOptions(): array
    {
        return self::options(ForfeitPolicy::cases());
    }

    /**
     * @return array<string, string>
     */
    public static function roundRuleOptions(): array
    {
        return self::options(RoundRule::cases());
    }

    /**
     * @template T of BackedEnum&HasLabel
     *
     * @param  array<int, T>  $cases
     * @return array<string, string>
     */
    private static function options(array $cases): array
    {
        $options = [];

        foreach ($cases as $case) {
            $label = $case->getLabel();
            $options[(string) $case->value] = is_string($label) ? $label : '';
        }

        return $options;
    }
}
