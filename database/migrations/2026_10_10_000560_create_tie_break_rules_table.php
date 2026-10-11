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
        Schema::create('tie_break_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->unsignedSmallInteger('position');
            $table->string('rule_type');
            $table->foreignId('param_event_id')->nullable()->constrained('events');
            $table->foreignId('param_category_id')->nullable()->constrained('categories');
            $table->timestamps();
            $table->unique(['edition_id', 'position']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'alter table tie_break_rules add constraint tie_break_rules_single_parameter check ('
                ."(rule_type = 'event_rank' and param_event_id is not null and param_category_id is null) "
                ."or (rule_type = 'category_points' and param_category_id is not null and param_event_id is null) "
                ."or (rule_type not in ('event_rank', 'category_points') and param_event_id is null and param_category_id is null))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tie_break_rules');
    }
};
