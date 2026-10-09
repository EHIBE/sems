<?php

declare(strict_types=1);

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\DTOs\CategoryData;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Queries\EloquentCategoryList;

it('binds the category list contract to the Eloquent implementation', function (): void {
    expect(app(CategoryList::class))->toBeInstanceOf(EloquentCategoryList::class);
});

it('lists categories by sort order, then name, then id, as data objects', function (): void {
    Category::factory()->sortedAt(2)->create(['slug' => 'b', 'name' => 'Bravo']);
    Category::factory()->sortedAt(1)->create(['slug' => 'z', 'name' => 'Zulu']);
    Category::factory()->sortedAt(2)->create(['slug' => 'a', 'name' => 'Alpha']);
    $firstTwin = Category::factory()->sortedAt(3)->create(['slug' => 'twin-1', 'name' => 'Twin']);
    $secondTwin = Category::factory()->sortedAt(3)->create(['slug' => 'twin-2', 'name' => 'Twin']);

    $categories = app(CategoryList::class)->all();

    expect($categories)->each->toBeInstanceOf(CategoryData::class)
        ->and(array_map(fn (CategoryData $category): string => $category->slug, $categories))
        ->toBe(['z', 'a', 'b', 'twin-1', 'twin-2'])
        ->and($categories[3]->id)->toBe($firstTwin->id)
        ->and($categories[4]->id)->toBe($secondTwin->id);
});

it('lists no categories as an empty array', function (): void {
    expect(app(CategoryList::class)->all())->toBe([]);
});

it('finds a category with every documented field', function (): void {
    $category = Category::factory()->sortedAt(3)->create([
        'slug' => 'socio-cultural',
        'name' => 'Socio-Cultural',
        'color_token' => 'pink',
    ]);

    expect(app(CategoryList::class)->find($category->id))->toEqual(new CategoryData(
        id: $category->id,
        slug: 'socio-cultural',
        name: 'Socio-Cultural',
        colorToken: 'pink',
        sort: 3,
    ));
});

it('returns null for a category that does not exist', function (): void {
    expect(app(CategoryList::class)->find(999))->toBeNull();
});

it('tells whether a category exists', function (): void {
    $category = Category::factory()->create();
    $list = app(CategoryList::class);

    expect($list->exists($category->id))->toBeTrue()
        ->and($list->exists($category->id + 1))->toBeFalse();
});
