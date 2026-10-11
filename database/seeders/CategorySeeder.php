<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Directory\Models\Category;
use Illuminate\Database\Seeder;

final class CategorySeeder extends Seeder
{
    private const array CATEGORIES = [
        ['slug' => 'sports', 'name' => 'Sports', 'color_token' => 'green', 'sort' => 1],
        ['slug' => 'academic', 'name' => 'Academic', 'color_token' => 'blue', 'sort' => 2],
        ['slug' => 'socio-cultural', 'name' => 'Socio-Cultural', 'color_token' => 'pink', 'sort' => 3],
        ['slug' => 'hiyas', 'name' => 'Hiyas', 'color_token' => 'red', 'sort' => 4],
        ['slug' => 'partner-clubs', 'name' => 'Partner Clubs', 'color_token' => 'orange', 'sort' => 5],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $attributes) {
            Category::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                [
                    'name' => $attributes['name'],
                    'color_token' => $attributes['color_token'],
                    'sort' => $attributes['sort'],
                ],
            );
        }
    }
}
