<?php

declare(strict_types=1);

use App\Features\Directory\Models\Venue;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;

it('rejects a second venue with the same name', function (): void {
    Venue::factory()->create(['name' => 'Open Field']);

    expect(fn (): Venue => Venue::factory()->create(['name' => 'Open Field']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('stores a venue without notes', function (): void {
    $venue = Venue::factory()->create(['name' => 'Library']);

    expect($venue->fresh()?->notes)->toBeNull();
});

it('mass assigns only the documented columns', function (): void {
    expect(fn (): Venue => new Venue(['id' => 99]))->toThrow(MassAssignmentException::class);

    $venue = new Venue(['name' => 'Library', 'notes' => 'Quiet hours apply.']);

    expect($venue->notes)->toBe('Quiet hours apply.');
});

it('builds the venue data object from the stored columns', function (): void {
    $venue = Venue::factory()->withNotes('Bring a printed schedule.')->create(['name' => 'Auditorium']);

    $data = $venue->toData();

    expect($data->id)->toBe($venue->id)
        ->and($data->name)->toBe('Auditorium')
        ->and($data->notes)->toBe('Bring a printed schedule.');
});
