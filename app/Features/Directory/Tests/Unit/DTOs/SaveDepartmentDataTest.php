<?php

declare(strict_types=1);

use App\Features\Directory\DTOs\SaveDepartmentData;

it('builds the input from validated form data and the record id', function (): void {
    $data = SaveDepartmentData::fromForm([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'color_outline' => '#6B7280',
    ], 7);

    expect($data->id)->toBe(7)
        ->and($data->code)->toBe('CHS')
        ->and($data->name)->toBe('College of Health Sciences')
        ->and($data->teamName)->toBe('White Wolves')
        ->and($data->colorFill)->toBe('#FFFFFF')
        ->and($data->colorText)->toBe('#000000')
        ->and($data->colorOutline)->toBe('#6B7280');
});

it('has no id when the form creates a record', function (): void {
    $data = SaveDepartmentData::fromForm([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
    ]);

    expect($data->id)->toBeNull();
});

it('stores a missing or blank outline colour as null', function (mixed $outline): void {
    $data = SaveDepartmentData::fromForm([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => $outline,
    ]);

    expect($data->colorOutline)->toBeNull();
})->with([
    'null' => [null],
    'empty string' => [''],
    'not a string' => [42],
]);

it('rejects form data that lacks a required text value', function (string $missing): void {
    $form = [
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
    ];
    unset($form[$missing]);

    expect(fn (): SaveDepartmentData => SaveDepartmentData::fromForm($form))->toThrow(InvalidArgumentException::class);
})->with(['code', 'name', 'team_name', 'color_fill', 'color_text']);
