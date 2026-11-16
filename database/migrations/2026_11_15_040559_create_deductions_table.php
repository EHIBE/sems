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
        Schema::create('deductions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('deliberation_id')->constrained('deliberations');
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('team_id')->constrained('teams');
            $table->unsignedInteger('points_tenths');
            $table->string('reason', 500);
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users');
            $table->string('removal_reason', 500)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deductions add constraint deductions_points_positive check (points_tenths > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deductions');
    }
};
