<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Exceptions\InvalidTieBreakRulesException;
use App\Features\Editions\Filament\Support\TieBreakRulesFormData;

it('puts total points first and numbers the form rules from two in the order given', function (): void {
    $rules = TieBreakRulesFormData::rules(['rules' => [
        'b7f1' => ['type' => 'gold_count'],
        'c9d2' => ['type' => 'manual'],
    ]]);

    expect($rules)->toEqual([
        new TieBreakRuleData(1, TieRuleType::TotalPoints),
        new TieBreakRuleData(2, TieRuleType::GoldCount),
        new TieBreakRuleData(3, TieRuleType::Manual),
    ]);
});

it('returns only total points for an empty or malformed rules value', function (mixed $rules): void {
    expect(TieBreakRulesFormData::rules(['rules' => $rules]))->toEqual([new TieBreakRuleData(1, TieRuleType::TotalPoints)]);
})->with([
    'empty list' => [[]],
    'not a list' => ['gold_count'],
    'null' => [null],
]);

it('returns only total points when the state has no rules key', function (): void {
    expect(TieBreakRulesFormData::rules([]))->toEqual([new TieBreakRuleData(1, TieRuleType::TotalPoints)]);
});

it('reads event and category ids from whole numbers and digit strings', function (): void {
    $rules = TieBreakRulesFormData::rules(['rules' => [
        ['type' => 'event_rank', 'event_id' => '12'],
        ['type' => 'event_rank', 'event_id' => 13],
        ['type' => 'category_points', 'category_id' => '4'],
    ]]);

    expect($rules[1]->parameterEventId)->toBe(12)
        ->and($rules[2]->parameterEventId)->toBe(13)
        ->and($rules[3]->parameterCategoryId)->toBe(4);
});

it('leaves an identifier empty when the value is not a whole number', function (mixed $value): void {
    $rules = TieBreakRulesFormData::rules(['rules' => [['type' => 'event_rank', 'event_id' => $value]]]);

    expect($rules[1]->parameterEventId)->toBeNull();
})->with([
    'null' => [null],
    'text' => ['abc'],
    'decimal' => ['1.5'],
    'negative' => ['-3'],
    'array' => [[1]],
]);

it('drops a parameter the rule type does not take, so stale form values never reach the action', function (): void {
    $rules = TieBreakRulesFormData::rules(['rules' => [
        ['type' => 'gold_count', 'event_id' => '12', 'category_id' => '4'],
        ['type' => 'event_rank', 'event_id' => '12', 'category_id' => '4'],
        ['type' => 'category_points', 'event_id' => '12', 'category_id' => '4'],
    ]]);

    expect($rules[1])->toEqual(new TieBreakRuleData(2, TieRuleType::GoldCount))
        ->and($rules[2])->toEqual(new TieBreakRuleData(3, TieRuleType::EventRank, 12))
        ->and($rules[3])->toEqual(new TieBreakRuleData(4, TieRuleType::CategoryPoints, null, 4));
});

it('keeps a forged total points rule so the action can refuse it', function (): void {
    $rules = TieBreakRulesFormData::rules(['rules' => [['type' => 'total_points']]]);

    expect($rules[1]->type)->toBe(TieRuleType::TotalPoints)
        ->and($rules[1]->position)->toBe(2);
});

it('refuses a rule without a known type and names its position', function (mixed $type): void {
    $attempt = fn (): array => TieBreakRulesFormData::rules(['rules' => [['type' => 'gold_count'], ['type' => $type]]]);

    expect($attempt)->toThrow(InvalidTieBreakRulesException::class, 'Rule 3 needs a type.');
})->with([
    'missing' => [null],
    'unknown' => ['most_wins'],
    'not text' => [7],
]);

it('refuses a rule item that is not a map', function (): void {
    $attempt = fn (): array => TieBreakRulesFormData::rules(['rules' => ['gold_count']]);

    expect($attempt)->toThrow(InvalidTieBreakRulesException::class, 'Rule 2 needs a type.');
});
