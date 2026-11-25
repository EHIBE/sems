<?php

declare(strict_types=1);

use App\Features\Directory\Models\Team;
use Database\Seeders\TeamSeeder;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\seed;

it('seeds the five fixed teams with their squad names and colours', function (): void {
    seed(TeamSeeder::class);

    assertDatabaseCount('teams', 5);
    assertDatabaseHas('teams', [
        'code' => 'BC',
        'name' => 'Business College',
        'squad_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);
    assertDatabaseHas('teams', [
        'code' => 'CEAS',
        'name' => 'College of Education, Arts, and Sciences',
        'squad_name' => 'Black Manta Rays',
        'color_fill' => '#111111',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);
    assertDatabaseHas('teams', [
        'code' => 'CEAT',
        'name' => 'College of Engineering, Architecture, and Technology',
        'squad_name' => 'Orange Foxes',
        'color_fill' => '#F26B0F',
        'color_text' => '#000000',
        'color_outline' => null,
    ]);
    assertDatabaseHas('teams', [
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'squad_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'color_outline' => '#6B7280',
    ]);
    assertDatabaseHas('teams', [
        'code' => 'SHS',
        'name' => 'Senior High School',
        'squad_name' => 'Yellow Tamaraws',
        'color_fill' => '#FFD400',
        'color_text' => '#000000',
        'color_outline' => '#8A6D00',
    ]);
});

it('gives every white or yellow fill an outline', function (): void {
    seed(TeamSeeder::class);

    $outlined = Team::query()->whereIn('color_fill', ['#FFFFFF', '#FFD400'])->whereNull('color_outline')->count();

    expect($outlined)->toBe(0);
});

it('can run twice without duplicating teams', function (): void {
    seed(TeamSeeder::class);
    seed(TeamSeeder::class);

    assertDatabaseCount('teams', 5);
});

it('restores a seeded team to the documented values when it was edited', function (): void {
    seed(TeamSeeder::class);
    Team::query()->where('code', 'BC')->update(['squad_name' => 'Edited', 'color_fill' => '#000000']);

    seed(TeamSeeder::class);

    assertDatabaseHas('teams', ['code' => 'BC', 'squad_name' => 'Red Lions', 'color_fill' => '#C8102E']);
});

it('brings back a seeded team that was soft-deleted', function (): void {
    seed(TeamSeeder::class);
    Team::query()->where('code', 'SHS')->firstOrFail()->delete();

    seed(TeamSeeder::class);

    assertDatabaseCount('teams', 5);
    expect(Team::query()->where('code', 'SHS')->exists())->toBeTrue();
});

it('seeds every team with its department logo file', function (): void {
    seed(TeamSeeder::class);

    foreach (Team::query()->get() as $team) {
        expect($team->logo_path)->toBe('images/teams/'.strtolower($team->code).'.webp')
            ->and(public_path('images/teams/'.strtolower($team->code).'.webp'))->toBeFile();
    }
});

it('keeps the logo of a seeded team', function (): void {
    seed(TeamSeeder::class);
    Team::query()->where('code', 'BC')->update(['logo_path' => 'logos/bc.png']);

    seed(TeamSeeder::class);

    assertDatabaseHas('teams', ['code' => 'BC', 'logo_path' => 'logos/bc.png']);
});
