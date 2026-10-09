<?php

declare(strict_types=1);

use App\Features\Directory\DTOs\SaveVenueData;

it('builds the input from validated form data and the record id', function (): void {
    $data = SaveVenueData::fromForm(['name' => 'Library', 'notes' => 'Quiet hours apply.'], 3);

    expect($data->id)->toBe(3)
        ->and($data->name)->toBe('Library')
        ->and($data->notes)->toBe('Quiet hours apply.');
});

it('has no id when the form creates a record', function (): void {
    expect(SaveVenueData::fromForm(['name' => 'Library'])->id)->toBeNull();
});

it('stores missing or blank notes as null', function (mixed $notes): void {
    expect(SaveVenueData::fromForm(['name' => 'Library', 'notes' => $notes])->notes)->toBeNull();
})->with([
    'null' => [null],
    'empty string' => [''],
    'not a string' => [42],
]);

it('rejects form data without a name', function (): void {
    expect(fn (): SaveVenueData => SaveVenueData::fromForm(['notes' => 'Quiet hours apply.']))->toThrow(InvalidArgumentException::class);
});
