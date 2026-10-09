<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Directory\Models\Department;
use Illuminate\Database\Seeder;

final class DepartmentSeeder extends Seeder
{
    private const array DEPARTMENTS = [
        [
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ],
        [
            'code' => 'CEAS',
            'name' => 'College of Education, Arts, and Sciences',
            'team_name' => 'Black Manta Rays',
            'color_fill' => '#111111',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ],
        [
            'code' => 'CEAT',
            'name' => 'College of Engineering, Architecture, and Technology',
            'team_name' => 'Orange Foxes',
            'color_fill' => '#F26B0F',
            'color_text' => '#000000',
            'color_outline' => null,
        ],
        [
            'code' => 'CHS',
            'name' => 'College of Health Sciences',
            'team_name' => 'White Wolves',
            'color_fill' => '#FFFFFF',
            'color_text' => '#000000',
            'color_outline' => '#6B7280',
        ],
        [
            'code' => 'SHS',
            'name' => 'Senior High School',
            'team_name' => 'Yellow Tamaraws',
            'color_fill' => '#FFD400',
            'color_text' => '#000000',
            'color_outline' => '#8A6D00',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEPARTMENTS as $attributes) {
            $department = Department::withTrashed()->updateOrCreate(
                ['code' => $attributes['code']],
                [
                    'name' => $attributes['name'],
                    'team_name' => $attributes['team_name'],
                    'color_fill' => $attributes['color_fill'],
                    'color_text' => $attributes['color_text'],
                    'color_outline' => $attributes['color_outline'],
                ],
            );

            if ($department->trashed()) {
                $department->restore();
            }
        }
    }
}
