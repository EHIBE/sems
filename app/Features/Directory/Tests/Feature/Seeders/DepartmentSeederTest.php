<?php

declare(strict_types=1);

use App\Features\Directory\Models\Department;
use Database\Seeders\DepartmentSeeder;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\seed;

it('seeds the five fixed departments with their team names and colours', function (): void {
    seed(DepartmentSeeder::class);

    assertDatabaseCount('departments', 5);
    assertDatabaseHas('departments', [
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);
    assertDatabaseHas('departments', [
        'code' => 'CEAS',
        'name' => 'College of Education, Arts, and Sciences',
        'team_name' => 'Black Manta Rays',
        'color_fill' => '#111111',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);
    assertDatabaseHas('departments', [
        'code' => 'CEAT',
        'name' => 'College of Engineering, Architecture, and Technology',
        'team_name' => 'Orange Foxes',
        'color_fill' => '#F26B0F',
        'color_text' => '#000000',
        'color_outline' => null,
    ]);
    assertDatabaseHas('departments', [
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'color_outline' => '#6B7280',
    ]);
    assertDatabaseHas('departments', [
        'code' => 'SHS',
        'name' => 'Senior High School',
        'team_name' => 'Yellow Tamaraws',
        'color_fill' => '#FFD400',
        'color_text' => '#000000',
        'color_outline' => '#8A6D00',
    ]);
});

it('gives every white or yellow fill an outline', function (): void {
    seed(DepartmentSeeder::class);

    $outlined = Department::query()->whereIn('color_fill', ['#FFFFFF', '#FFD400'])->whereNull('color_outline')->count();

    expect($outlined)->toBe(0);
});

it('can run twice without duplicating departments', function (): void {
    seed(DepartmentSeeder::class);
    seed(DepartmentSeeder::class);

    assertDatabaseCount('departments', 5);
});

it('restores a seeded department to the documented values when it was edited', function (): void {
    seed(DepartmentSeeder::class);
    Department::query()->where('code', 'BC')->update(['team_name' => 'Edited', 'color_fill' => '#000000']);

    seed(DepartmentSeeder::class);

    assertDatabaseHas('departments', ['code' => 'BC', 'team_name' => 'Red Lions', 'color_fill' => '#C8102E']);
});

it('brings back a seeded department that was soft-deleted', function (): void {
    seed(DepartmentSeeder::class);
    Department::query()->where('code', 'SHS')->firstOrFail()->delete();

    seed(DepartmentSeeder::class);

    assertDatabaseCount('departments', 5);
    expect(Department::query()->where('code', 'SHS')->exists())->toBeTrue();
});

it('keeps the logo of a seeded department', function (): void {
    seed(DepartmentSeeder::class);
    Department::query()->where('code', 'BC')->update(['logo_path' => 'logos/bc.png']);

    seed(DepartmentSeeder::class);

    assertDatabaseHas('departments', ['code' => 'BC', 'logo_path' => 'logos/bc.png']);
});
