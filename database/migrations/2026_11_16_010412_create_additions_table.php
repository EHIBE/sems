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
        Schema::create('additions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('event_id')->nullable()->constrained('events');
            $table->unsignedInteger('points_tenths');
            $table->string('title', 100);
            $table->date('awarded_on');
            $table->unsignedSmallInteger('place')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->constrained('users');
            $table->string('active_key', 160)->nullable()->unique();
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users');
            $table->string('removal_reason', 500)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table additions add constraint additions_points_range check (points_tenths > 0 and points_tenths <= 100000)');
            DB::statement('alter table additions add constraint additions_place_positive check (place is null or place >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('additions');
    }
};
