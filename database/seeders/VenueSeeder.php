<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Directory\Models\Venue;
use Illuminate\Database\Seeder;

final class VenueSeeder extends Seeder
{
    private const array VENUES = [
        'Covered Area 1',
        'Covered Area 2',
        'Open Field',
        'Takraw Court',
        'Tennis Court',
        'Fitness Center',
        'Library',
        'Auditorium',
        'Conference Room C',
        'NDDU Grounds',
        'HRM Building',
        'LS 409',
        'LS 411',
        'AVR 1',
        'RB',
        'CPAR Room',
        'HRM Laboratory',
        'LS 212',
        'Discussion Room A',
        'SCO',
        'GADC Office',
        'Around Campus',
    ];

    public function run(): void
    {
        foreach (self::VENUES as $name) {
            Venue::query()->firstOrCreate(['name' => $name]);
        }
    }
}
