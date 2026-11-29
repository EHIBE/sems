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
        Schema::create('awards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('title', 100);
            $table->unsignedInteger('points_tenths');
            $table->string('active_key', 140)->nullable()->unique();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table awards add constraint awards_points_range check (points_tenths >= 0 and points_tenths <= 100000)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('awards');
    }
};
