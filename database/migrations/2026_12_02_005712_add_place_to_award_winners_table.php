<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('award_winners', function (Blueprint $table): void {
            $table->unsignedTinyInteger('place')->default(1)->after('team_id');
            $table->dropUnique(['active_key']);
            $table->unique(['active_key', 'place']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table award_winners add constraint award_winners_place_range check (place between 1 and 5)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table award_winners drop constraint award_winners_place_range');
        }

        DB::table('award_winners')->where('place', '>', 1)->delete();

        Schema::table('award_winners', function (Blueprint $table): void {
            $table->dropUnique(['active_key', 'place']);
            $table->unique(['active_key']);
            $table->dropColumn('place');
        });
    }
};
