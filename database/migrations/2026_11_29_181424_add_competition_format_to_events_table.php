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
        Schema::table('events', function (Blueprint $table): void {
            $table->string('competition_format')->default('final_ranking')->after('scoring_format');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table events add constraint events_competition_format_valid check (competition_format in ('final_ranking', 'round_robin', 'single_elimination', 'double_elimination'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table events drop constraint events_competition_format_valid');
        }

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn('competition_format');
        });
    }
};
