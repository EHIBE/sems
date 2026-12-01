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
        Schema::create('deduction_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('round_id')->nullable()->constrained('rounds');
            $table->unsignedInteger('points_tenths');
            $table->string('guideline_article', 100);
            $table->string('note', 1000);
            $table->timestamp('occurred_at');
            $table->string('status', 20);
            $table->foreignId('filed_by')->constrained('users');
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['edition_id', 'status']);
            $table->index(['event_id', 'team_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports add constraint deduction_reports_points_positive check (points_tenths > 0)');
            DB::statement("alter table deduction_reports add constraint deduction_reports_status_known check (status in ('pending', 'approved', 'rejected', 'withdrawn'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_reports');
    }
};
