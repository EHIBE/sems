<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Models\TieBreakRule;
use App\Features\Editions\Tests\Support\EventRows;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

use function Pest\Laravel\assertDatabaseCount;

it('keeps one rule per position inside an edition', function (): void {
    $edition = Edition::factory()->createOne();
    TieBreakRule::factory()->for($edition)->atPosition(1)->create();

    expect(fn () => TieBreakRule::factory()->for($edition)->ofType(TieRuleType::GoldCount)->atPosition(1)->create())
        ->toThrow(UniqueConstraintViolationException::class);
    assertDatabaseCount('tie_break_rules', 1);
});

it('allows the same position in different editions', function (): void {
    TieBreakRule::factory()->for(Edition::factory())->atPosition(1)->create();
    TieBreakRule::factory()->for(Edition::factory())->atPosition(1)->create();

    assertDatabaseCount('tie_break_rules', 2);
});

it('requires an existing edition', function (): void {
    expect(fn () => TieBreakRule::factory()->create(['edition_id' => 999]))->toThrow(QueryException::class);
    assertDatabaseCount('tie_break_rules', 0);
});

it('requires an existing event and an existing category for the parameters', function (): void {
    $edition = Edition::factory()->createOne();

    expect(fn () => TieBreakRule::factory()->for($edition)->atPosition(2)->forEvent(999)->create())->toThrow(QueryException::class)
        ->and(fn () => TieBreakRule::factory()->for($edition)->atPosition(3)->forCategory(999)->create())->toThrow(QueryException::class);
    assertDatabaseCount('tie_break_rules', 0);
});

it('stores the event and category parameters and casts the rule type to the enum', function (): void {
    $edition = Edition::factory()->createOne();
    $eventId = EventRows::event($edition->id);
    $categoryId = EventRows::category();

    $eventRule = TieBreakRule::factory()->for($edition)->atPosition(2)->forEvent($eventId)->createOne();
    $categoryRule = TieBreakRule::factory()->for($edition)->atPosition(3)->forCategory($categoryId)->createOne();

    expect($eventRule->refresh()->rule_type)->toBe(TieRuleType::EventRank)
        ->and($eventRule->param_event_id)->toBe($eventId)
        ->and($eventRule->param_category_id)->toBeNull()
        ->and($categoryRule->refresh()->rule_type)->toBe(TieRuleType::CategoryPoints)
        ->and($categoryRule->param_category_id)->toBe($categoryId)
        ->and($categoryRule->param_event_id)->toBeNull();
});

it('belongs to its edition', function (): void {
    $edition = Edition::factory()->createOne();
    $rule = TieBreakRule::factory()->for($edition)->createOne();

    expect($rule->edition->id)->toBe($edition->id);
});

it('maps a stored rule into the rule data object', function (): void {
    $edition = Edition::factory()->createOne();
    $eventId = EventRows::event($edition->id);

    $rule = TieBreakRule::factory()->for($edition)->atPosition(4)->forEvent($eventId)->createOne();

    expect($rule->toData())->toEqual(new TieBreakRuleData(4, TieRuleType::EventRank, $eventId))
        ->and($rule->auditValues())->toBe(['position' => 4, 'type' => 'event_rank', 'event_id' => $eventId, 'category_id' => null]);
});

it('builds a total points rule at position one by default', function (): void {
    $rule = TieBreakRule::factory()->createOne();

    expect($rule->position)->toBe(1)
        ->and($rule->rule_type)->toBe(TieRuleType::TotalPoints)
        ->and($rule->param_event_id)->toBeNull()
        ->and($rule->param_category_id)->toBeNull();
});
