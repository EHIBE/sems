<?php

declare(strict_types=1);

use App\Features\Directory\Models\Category;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\UniqueConstraintViolationException;

it('rejects a second category with the same slug', function (): void {
    Category::factory()->create(['slug' => 'sports']);

    expect(fn (): Category => Category::factory()->create(['slug' => 'sports']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows two categories to share a name', function (): void {
    Category::factory()->create(['slug' => 'first', 'name' => 'Same']);

    $second = Category::factory()->create(['slug' => 'second', 'name' => 'Same']);

    expect($second->exists)->toBeTrue();
});

it('mass assigns only the documented columns', function (): void {
    expect(fn (): Category => new Category(['id' => 99]))->toThrow(MassAssignmentException::class);

    $category = new Category(['slug' => 'hiyas', 'name' => 'Hiyas', 'color_token' => 'red', 'sort' => '4']);

    expect($category->sort)->toBe(4);
});

it('builds the category data object from the stored columns', function (): void {
    $category = Category::factory()->sortedAt(3)->create([
        'slug' => 'socio-cultural',
        'name' => 'Socio-Cultural',
        'color_token' => 'pink',
    ]);

    $data = $category->toData();

    expect($data->id)->toBe($category->id)
        ->and($data->slug)->toBe('socio-cultural')
        ->and($data->name)->toBe('Socio-Cultural')
        ->and($data->colorToken)->toBe('pink')
        ->and($data->sort)->toBe(3);
});
