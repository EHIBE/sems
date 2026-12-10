<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Team;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $this->call(array_values(array_filter([
                SuperAdminSeeder::class,
                BrandingSeeder::class,
                Team::withTrashed()->exists() ? null : TeamSeeder::class,
                Category::query()->exists() ? null : CategorySeeder::class,
                VenueSeeder::class,
            ])));
        });

        $this->command->info('Production baseline ready. Sign in as the super administrator and create the edition.');
    }
}
