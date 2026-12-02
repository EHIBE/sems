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
        Schema::create('award_places', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('award_id')->constrained('awards')->cascadeOnDelete();
            $table->unsignedTinyInteger('place');
            $table->unsignedInteger('points_tenths');
            $table->timestamps();

            $table->unique(['award_id', 'place']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table award_places add constraint award_places_place_range check (place between 2 and 5)');
            DB::statement('alter table award_places add constraint award_places_points_range check (points_tenths <= 100000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('award_places');
    }
};
