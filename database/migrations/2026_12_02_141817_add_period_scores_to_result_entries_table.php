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
        Schema::table('result_entries', function (Blueprint $table): void {
            $table->json('period_scores')->nullable()->after('raw_score');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table result_entries add constraint result_entries_period_scores_list check (period_scores is null or (json_type(period_scores) = 'ARRAY' and json_length(period_scores) between 1 and 10))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table result_entries drop constraint result_entries_period_scores_list');
        }

        Schema::table('result_entries', function (Blueprint $table): void {
            $table->dropColumn('period_scores');
        });
    }
};
