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
        Schema::create('round_sides', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('rounds')->cascadeOnDelete();
            $table->unsignedTinyInteger('side');
            $table->foreignId('event_entry_id')->nullable()->constrained('event_entries');
            $table->foreignId('source_round_id')->nullable()->constrained('rounds');
            $table->string('source_outcome')->nullable();
            $table->timestamps();
            $table->unique(['round_id', 'side']);
            $table->index('source_round_id');
            $table->index('event_entry_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table round_sides add constraint round_sides_side_valid check (side in (1, 2))');
            DB::statement('alter table round_sides add constraint round_sides_one_source check ((event_entry_id is null) <> (source_round_id is null))');
            DB::statement("alter table round_sides add constraint round_sides_outcome_valid check ((source_round_id is null and source_outcome is null) or (source_round_id is not null and source_outcome in ('winner', 'loser')))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('round_sides');
    }
};
