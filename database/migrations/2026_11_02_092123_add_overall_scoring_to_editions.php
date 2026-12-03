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
        Schema::table('editions', function (Blueprint $table): void {
            $table->string('overall_scoring_method', 20)->default('accumulated')->after('release_delay_minutes');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'alter table editions add constraint editions_overall_scoring_method check ('
                ."overall_scoring_method in ('accumulated', 'percentage'))"
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table editions drop constraint editions_overall_scoring_method');
        }

        Schema::table('editions', function (Blueprint $table): void {
            $table->dropColumn('overall_scoring_method');
        });
    }
};
