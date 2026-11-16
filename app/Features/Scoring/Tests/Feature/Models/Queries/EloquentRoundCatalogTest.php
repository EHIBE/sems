<?php

declare(strict_types=1);

use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Queries\EloquentRoundCatalog;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Features\Submissions\Tests\Support\QueryCounter;

it('is the implementation bound to the round catalog contract', function (): void {
    expect(app(RoundCatalog::class))->toBeInstanceOf(EloquentRoundCatalog::class);
});

it('finds a round by id as plain data', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(2)->judged()->withEntryOrder(5, 4)->createOne(['name' => 'Final']);

    $found = app(RoundCatalog::class)->find($round->id);

    expect($found)->toBeInstanceOf(RoundData::class);
    expect($found?->id)->toBe($round->id);
    expect($found?->eventId)->toBe(7);
    expect($found?->name)->toBe('Final');
    expect($found?->sequence)->toBe(2);
    expect($found?->kind)->toBe(RoundKind::Judged);
    expect($found?->entryOrder)->toBe([5, 4]);
    expect($found?->officialVersionId)->toBeNull();
});

it('returns nothing for an unknown round', function (): void {
    expect(app(RoundCatalog::class)->find(404))->toBeNull();
});

it('lists the rounds of one event by sequence and no others', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    Round::factory()->forEvent(7)->inSequence(3)->createOne(['name' => 'Third']);
    Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'First']);
    Round::factory()->forEvent(8)->inSequence(2)->createOne(['name' => 'Elsewhere']);
    Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Second']);

    $rounds = app(RoundCatalog::class)->forEvent(7);

    expect(array_map(fn (RoundData $round): string => $round->name, $rounds))->toBe(['First', 'Second', 'Third']);
});

it('lists no rounds for an event without any', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    expect(app(RoundCatalog::class)->forEvent(7))->toBe([])
        ->and(app(RoundCatalog::class)->forEvent(404))->toBe([]);
});

it('tells whether a round belongs to an event', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    $round = Round::factory()->forEvent(7)->createOne();

    $rounds = app(RoundCatalog::class);

    expect($rounds->belongsToEvent($round->id, 7))->toBeTrue()
        ->and($rounds->belongsToEvent($round->id, 8))->toBeFalse()
        ->and($rounds->belongsToEvent($round->id + 1, 7))->toBeFalse();
});

it('lists the rounds of many events in one query, each the same as for the event alone', function (): void {
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    ScoringWorld::event($catalog, 9);
    Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Second']);
    Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'First']);
    Round::factory()->forEvent(8)->inSequence(1)->createOne(['name' => 'Elsewhere']);
    $rounds = app(RoundCatalog::class);

    $batch = [];
    $queries = QueryCounter::during(static function () use ($rounds, &$batch): void {
        $batch = $rounds->forEvents([7, 8, 9, 404, 7]);
    });

    expect($queries)->toBe(1);
    expect($batch)->toEqual([7 => $rounds->forEvent(7), 8 => $rounds->forEvent(8)]);
    expect(QueryCounter::during(static fn (): array => $rounds->forEvents([])))->toBe(0);
    expect($rounds->forEvents([]))->toBe([]);
});
