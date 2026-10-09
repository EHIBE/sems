<?php

declare(strict_types=1);

use App\Features\Directory\Contracts\VenueList;
use App\Features\Directory\DTOs\VenueData;
use App\Features\Directory\Models\Queries\EloquentVenueList;
use App\Features\Directory\Models\Venue;

it('binds the venue list contract to the Eloquent implementation', function (): void {
    expect(app(VenueList::class))->toBeInstanceOf(EloquentVenueList::class);
});

it('lists venues by name as data objects', function (): void {
    foreach (['Open Field', 'Auditorium', 'Takraw Court', 'Library'] as $name) {
        Venue::factory()->create(['name' => $name]);
    }

    $venues = app(VenueList::class)->all();

    expect($venues)->each->toBeInstanceOf(VenueData::class)
        ->and(array_map(fn (VenueData $venue): string => $venue->name, $venues))
        ->toBe(['Auditorium', 'Library', 'Open Field', 'Takraw Court']);
});

it('lists no venues as an empty array', function (): void {
    expect(app(VenueList::class)->all())->toBe([]);
});

it('finds a venue with every documented field', function (): void {
    $venue = Venue::factory()->withNotes('Quiet hours apply.')->create(['name' => 'Library']);

    expect(app(VenueList::class)->find($venue->id))->toEqual(new VenueData(
        id: $venue->id,
        name: 'Library',
        notes: 'Quiet hours apply.',
    ));
});

it('returns null for a venue that does not exist', function (): void {
    expect(app(VenueList::class)->find(999))->toBeNull();
});

it('tells whether a venue exists', function (): void {
    $venue = Venue::factory()->create();
    $list = app(VenueList::class);

    expect($list->exists($venue->id))->toBeTrue()
        ->and($list->exists($venue->id + 1))->toBeFalse();
});
