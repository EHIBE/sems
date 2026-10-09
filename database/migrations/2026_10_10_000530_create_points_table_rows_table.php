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
        Schema::create('points_table_rows', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->unsignedSmallInteger('rank');
            $table->decimal('points', 6, 1);
            $table->timestamps();
            $table->unique(['event_id', 'rank']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table points_table_rows add constraint points_table_rows_points_non_negative check (points >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('points_table_rows');
    }
};
