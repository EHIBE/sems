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
        Schema::create('judge_tally_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judge_assignment_id')->constrained('judge_assignments');
            $table->foreignId('round_id')->constrained('rounds');
            $table->unsignedSmallInteger('revision');
            $table->foreignId('entered_by')->constrained('users');
            $table->string('disk');
            $table->string('path');
            $table->string('mime');
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['judge_assignment_id', 'round_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table judge_tally_photos add constraint judge_tally_photos_size_limit check (size <= 1572864)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_tally_photos');
    }
};
