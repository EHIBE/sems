<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Editions\Enums\TieRuleType;
use App\Shared\Settings\BrandingLabel;

final class TieRuleLabels
{
    public static function label(TieRuleType $type): string
    {
        return match ($type) {
            TieRuleType::TotalPoints => 'Total points',
            TieRuleType::GoldCount => 'More gold medals',
            TieRuleType::SilverCount => 'More silver medals',
            TieRuleType::BronzeCount => 'More bronze medals',
            TieRuleType::EventRank => 'Better rank in an event',
            TieRuleType::CategoryPoints => 'More points in a category',
            TieRuleType::FewerForfeits => 'Fewer forfeits or disqualifications',
            TieRuleType::Manual => 'Manual decision by '.BrandingLabel::tabulator(),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (TieRuleType::cases() as $type) {
            if ($type !== TieRuleType::TotalPoints) {
                $options[$type->value] = self::label($type);
            }
        }

        return $options;
    }
}
