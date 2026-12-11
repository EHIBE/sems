<?php

declare(strict_types=1);

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Directory\DTOs\CategoryData;
use App\Features\Directory\Models\Category;
use Database\Seeders\CategorySeeder;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\seed;

it('seeds the six categories with their colour tokens in the documented order', function (): void {
    seed(CategorySeeder::class);

    assertDatabaseCount('categories', 6);
    assertDatabaseHas('categories', ['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green', 'sort' => 1]);
    assertDatabaseHas('categories', ['slug' => 'academic', 'name' => 'Academic', 'color_token' => 'blue', 'sort' => 2]);
    assertDatabaseHas('categories', ['slug' => 'socio-cultural', 'name' => 'Socio-Cultural', 'color_token' => 'pink', 'sort' => 3]);
    assertDatabaseHas('categories', ['slug' => 'partner-clubs', 'name' => 'Partner Clubs', 'color_token' => 'orange', 'sort' => 5]);
    assertDatabaseHas('categories', ['slug' => 'alumni', 'name' => 'Alumni', 'color_token' => 'purple', 'sort' => 6]);
    assertDatabaseHas('categories', ['slug' => 'special', 'name' => 'Special', 'color_token' => 'red', 'sort' => 7]);
});

it('lists the seeded categories as Sports, Academic, Socio-Cultural, Partner Clubs, Alumni and Special, with Hiyas as a Socio-Cultural pageant', function (): void {
    seed(CategorySeeder::class);

    $names = array_map(fn (CategoryData $category): string => $category->name, app(CategoryList::class)->all());

    expect($names)->toBe(['Sports', 'Academic', 'Socio-Cultural', 'Partner Clubs', 'Alumni', 'Special']);
});

it('can run twice without duplicating categories', function (): void {
    seed(CategorySeeder::class);
    seed(CategorySeeder::class);

    assertDatabaseCount('categories', 6);
});

it('restores a seeded category to the documented values when it was edited', function (): void {
    seed(CategorySeeder::class);
    Category::query()->where('slug', 'sports')->update(['name' => 'Edited', 'color_token' => 'black', 'sort' => 9]);

    seed(CategorySeeder::class);

    assertDatabaseHas('categories', ['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green', 'sort' => 1]);
});
