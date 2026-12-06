<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call([
                SuperAdminSeeder::class,
                BrandingSeeder::class,
                TeamSeeder::class,
                CategorySeeder::class,
                VenueSeeder::class,
            ]);
        });

        $this->command->info('Production baseline ready. Sign in as the super administrator and create the edition.');
    }
}
