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
        Schema::table('rounds', function (Blueprint $table): void {
            $table->string('bracket')->nullable()->after('format');
            $table->unsignedTinyInteger('bracket_round')->nullable()->after('bracket');
            $table->unsignedSmallInteger('bracket_position')->nullable()->after('bracket_round');
            $table->boolean('is_conditional')->default(false)->after('bracket_position');
            $table->unique(['event_id', 'bracket', 'bracket_round', 'bracket_position']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table rounds add constraint rounds_bracket_valid check (bracket is null or bracket in ('winners', 'losers', 'grand_final', 'third_place', 'group'))");
            DB::statement('alter table rounds add constraint rounds_bracket_placement_complete check ((bracket is null and bracket_round is null and bracket_position is null) or (bracket is not null and bracket_round between 1 and 127 and bracket_position between 1 and 64))');
            DB::statement('alter table rounds add constraint rounds_conditional_in_bracket check (is_conditional = 0 or bracket is not null)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table rounds drop constraint rounds_conditional_in_bracket');
            DB::statement('alter table rounds drop constraint rounds_bracket_placement_complete');
            DB::statement('alter table rounds drop constraint rounds_bracket_valid');
        }

        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropUnique(['event_id', 'bracket', 'bracket_round', 'bracket_position']);
            $table->dropColumn(['bracket', 'bracket_round', 'bracket_position', 'is_conditional']);
        });
    }
};
