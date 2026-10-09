<?php

declare(strict_types=1);

use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Filament\Support\TieRuleLabels;

it('labels every rule type in plain words', function (TieRuleType $type, string $label): void {
    expect(TieRuleLabels::label($type))->toBe($label);
})->with([
    'total points' => [TieRuleType::TotalPoints, 'Total points'],
    'gold' => [TieRuleType::GoldCount, 'More gold medals'],
    'silver' => [TieRuleType::SilverCount, 'More silver medals'],
    'bronze' => [TieRuleType::BronzeCount, 'More bronze medals'],
    'event rank' => [TieRuleType::EventRank, 'Better rank in an event'],
    'category points' => [TieRuleType::CategoryPoints, 'More points in a category'],
    'forfeits' => [TieRuleType::FewerForfeits, 'Fewer forfeits or disqualifications'],
    'manual' => [TieRuleType::Manual, 'Manual decision by COA'],
]);

it('offers every rule type except total points, which is fixed at the top', function (): void {
    $options = TieRuleLabels::options();

    expect(array_keys($options))->toBe(['gold_count', 'silver_count', 'bronze_count', 'event_rank', 'category_points', 'fewer_forfeits', 'manual'])
        ->and($options)->not->toHaveKey('total_points');
});
