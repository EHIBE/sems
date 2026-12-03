<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('alter table events drop constraint events_competition_format_valid');
        DB::statement("alter table events add constraint events_competition_format_valid check (competition_format in ('final_ranking', 'round_robin', 'single_elimination', 'double_elimination', 'round_robin_final'))");
        DB::statement('alter table rounds drop constraint rounds_bracket_valid');
        DB::statement("alter table rounds add constraint rounds_bracket_valid check (bracket is null or bracket in ('winners', 'losers', 'grand_final', 'third_place', 'group', 'final'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('alter table rounds drop constraint rounds_bracket_valid');
        DB::statement("alter table rounds add constraint rounds_bracket_valid check (bracket is null or bracket in ('winners', 'losers', 'grand_final', 'third_place', 'group'))");
        DB::statement('alter table events drop constraint events_competition_format_valid');
        DB::statement("alter table events add constraint events_competition_format_valid check (competition_format in ('final_ranking', 'round_robin', 'single_elimination', 'double_elimination'))");
    }
};
