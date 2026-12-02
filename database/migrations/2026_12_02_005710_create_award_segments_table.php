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
        Schema::create('award_segments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('award_id')->constrained('awards')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->unsignedSmallInteger('weight_hundredths');
            $table->timestamps();

            $table->unique(['award_id', 'event_id']);
            $table->index('event_id');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table award_segments add constraint award_segments_weight_range check (weight_hundredths between 1 and 10000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('award_segments');
    }
};
