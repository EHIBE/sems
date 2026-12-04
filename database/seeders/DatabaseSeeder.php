<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BrandingSeeder::class,
            LocalAccountsSeeder::class,
            TeamSeeder::class,
            CategorySeeder::class,
            VenueSeeder::class,
            ReferenceEventsSeeder::class,
        ]);
    }
}
