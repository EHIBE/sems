<?php

declare(strict_types=1);

use App\Features\Directory\Models\Venue;
use Database\Seeders\VenueSeeder;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\seed;

it('seeds the fifteen venues of both reference schedules', function (): void {
    seed(VenueSeeder::class);

    $names = Venue::query()->orderBy('id')->pluck('name')->all();

    expect($names)->toBe([
        'Covered Area 1',
        'Covered Area 2',
        'Open Field',
        'Takraw Court',
        'Tennis Court',
        'Fitness Center',
        'Library',
        'Auditorium',
        'Conference Room C',
        'NDDU Grounds',
        'HRM Building',
        'LS 409',
        'LS 411',
        'AVR 1',
        'RB',
        'CPAR Room',
        'HRM Laboratory',
        'LS 212',
        'Discussion Room A',
        'SCO',
        'GADC Office',
        'Around Campus',
    ]);
});

it('can run twice without duplicating venues', function (): void {
    seed(VenueSeeder::class);
    seed(VenueSeeder::class);

    assertDatabaseCount('venues', 22);
});

it('keeps the notes SSG wrote on a seeded venue', function (): void {
    seed(VenueSeeder::class);
    Venue::query()->where('name', 'Library')->update(['notes' => 'Quiet hours apply.']);

    seed(VenueSeeder::class);

    assertDatabaseHas('venues', ['name' => 'Library', 'notes' => 'Quiet hours apply.']);
    assertDatabaseCount('venues', 22);
});
