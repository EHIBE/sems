<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Directory\Models\Team;
use Illuminate\Database\Seeder;

final class TeamSeeder extends Seeder
{
    private const array TEAMS = [
        [
            'code' => 'BC',
            'name' => 'Business College',
            'squad_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ],
        [
            'code' => 'CEAS',
            'name' => 'College of Education, Arts, and Sciences',
            'squad_name' => 'Black Manta Rays',
            'color_fill' => '#111111',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ],
        [
            'code' => 'CEAT',
            'name' => 'College of Engineering, Architecture, and Technology',
            'squad_name' => 'Orange Foxes',
            'color_fill' => '#F26B0F',
            'color_text' => '#000000',
            'color_outline' => null,
        ],
        [
            'code' => 'CHS',
            'name' => 'College of Health Sciences',
            'squad_name' => 'White Wolves',
            'color_fill' => '#FFFFFF',
            'color_text' => '#000000',
            'color_outline' => '#6B7280',
        ],
        [
            'code' => 'SHS',
            'name' => 'Senior High School',
            'squad_name' => 'Yellow Tamaraws',
            'color_fill' => '#FFD400',
            'color_text' => '#000000',
            'color_outline' => '#8A6D00',
        ],
    ];

    public function run(): void
    {
        foreach (self::TEAMS as $attributes) {
            $team = Team::withTrashed()->updateOrCreate(
                ['code' => $attributes['code']],
                [
                    'name' => $attributes['name'],
                    'squad_name' => $attributes['squad_name'],
                    'color_fill' => $attributes['color_fill'],
                    'color_text' => $attributes['color_text'],
                    'color_outline' => $attributes['color_outline'],
                ],
            );

            if ($team->trashed()) {
                $team->restore();
            }

            if ($team->logo_path === null) {
                $team->logo_path = 'images/teams/'.strtolower($team->code).'.webp';
                $team->save();
            }
        }
    }
}
