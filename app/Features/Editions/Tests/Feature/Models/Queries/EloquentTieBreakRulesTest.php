<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\Queries\EloquentTieBreakRules;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Tests\Support\EventRows;

it('binds the tie-break rules contract to the Eloquent implementation', function (): void {
    expect(app(TieBreakRules::class))->toBeInstanceOf(EloquentTieBreakRules::class);
});

it('lists the rules of an edition by position with their parameters as data objects', function (): void {
    $edition = Edition::factory()->createOne();
    $eventId = EventRows::event($edition->id);
    $categoryId = EventRows::category();
    TieBreakRule::factory()->for($edition)->atPosition(3)->forCategory($categoryId)->create();
    TieBreakRule::factory()->for($edition)->atPosition(1)->create();
    TieBreakRule::factory()->for($edition)->atPosition(2)->forEvent($eventId)->create();

    $rules = app(TieBreakRules::class)->forEdition($edition->id);

    expect($rules)->toEqual([
        new TieBreakRuleData(1, TieRuleType::TotalPoints),
        new TieBreakRuleData(2, TieRuleType::EventRank, $eventId),
        new TieBreakRuleData(3, TieRuleType::CategoryPoints, null, $categoryId),
    ])->and(array_keys($rules))->toBe([0, 1, 2]);
});

it('lists only the rules of the asked edition', function (): void {
    $edition = Edition::factory()->createOne();
    $other = Edition::factory()->createOne();
    TieBreakRule::factory()->for($edition)->atPosition(1)->create();
    TieBreakRule::factory()->for($other)->atPosition(1)->create();
    TieBreakRule::factory()->for($other)->atPosition(2)->ofType(TieRuleType::GoldCount)->create();

    expect(app(TieBreakRules::class)->forEdition($edition->id))->toHaveCount(1)
        ->and(app(TieBreakRules::class)->forEdition($other->id))->toHaveCount(2);
});

it('lists an empty array for an edition without rules and for an unknown edition', function (): void {
    $edition = Edition::factory()->createOne();

    expect(app(TieBreakRules::class)->forEdition($edition->id))->toBe([])
        ->and(app(TieBreakRules::class)->forEdition(999))->toBe([]);
});
