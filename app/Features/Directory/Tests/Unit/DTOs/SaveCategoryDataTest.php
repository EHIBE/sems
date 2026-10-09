<?php

declare(strict_types=1);

use App\Features\Directory\DTOs\SaveCategoryData;

it('builds the input from validated form data and the record id', function (): void {
    $data = SaveCategoryData::fromForm([
        'slug' => 'socio-cultural',
        'name' => 'Socio-Cultural',
        'color_token' => 'pink',
        'sort' => 3,
    ], 5);

    expect($data->id)->toBe(5)
        ->and($data->slug)->toBe('socio-cultural')
        ->and($data->name)->toBe('Socio-Cultural')
        ->and($data->colorToken)->toBe('pink')
        ->and($data->sort)->toBe(3);
});

it('reads the sort order from a whole-number string as an integer', function (): void {
    $data = SaveCategoryData::fromForm([
        'slug' => 'hiyas',
        'name' => 'Hiyas',
        'color_token' => 'red',
        'sort' => '4',
    ]);

    expect($data->id)->toBeNull()
        ->and($data->sort)->toBe(4);
});

it('rejects a sort order that is not a whole number', function (mixed $sort): void {
    $form = ['slug' => 'hiyas', 'name' => 'Hiyas', 'color_token' => 'red', 'sort' => $sort];

    expect(fn (): SaveCategoryData => SaveCategoryData::fromForm($form))->toThrow(InvalidArgumentException::class);
})->with([
    'missing' => [null],
    'decimal' => ['1.5'],
    'negative' => ['-1'],
    'text' => ['first'],
    'array' => [[1]],
]);

it('rejects form data that lacks a required text value', function (string $missing): void {
    $form = ['slug' => 'hiyas', 'name' => 'Hiyas', 'color_token' => 'red', 'sort' => 4];
    unset($form[$missing]);

    expect(fn (): SaveCategoryData => SaveCategoryData::fromForm($form))->toThrow(InvalidArgumentException::class);
})->with(['slug', 'name', 'color_token']);
