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
            $table->unsignedTinyInteger('period_count')->default(0)->after('has_grand_final_reset');
            $table->unsignedTinyInteger('final_period_count')->default(0)->after('period_count');
            $table->string('period_label', 20)->nullable()->after('final_period_count');
            $table->string('extra_period_label', 20)->nullable()->after('period_label');
            $table->string('period_winner_rule', 20)->default('most_periods_won')->after('extra_period_label');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table events add constraint events_period_counts_valid check (period_count between 0 and 9 and final_period_count between 0 and 9 and (period_count = 0) = (final_period_count = 0))');
            DB::statement('alter table events add constraint events_period_label_set check (period_count = 0 or period_label is not null)');
            DB::statement("alter table events add constraint events_period_winner_rule_known check (period_winner_rule in ('most_periods_won', 'highest_total'))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table events drop constraint events_period_winner_rule_known');
            DB::statement('alter table events drop constraint events_period_label_set');
            DB::statement('alter table events drop constraint events_period_counts_valid');
        }

        Schema::table('events', function (Blueprint $table): void {
            $table->dropColumn(['period_count', 'final_period_count', 'period_label', 'extra_period_label', 'period_winner_rule']);
        });
    }
};
