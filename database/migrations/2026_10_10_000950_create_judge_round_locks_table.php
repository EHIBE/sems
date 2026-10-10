<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judge_round_locks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judge_assignment_id')->constrained('judge_assignments');
            $table->foreignId('round_id')->constrained('rounds');
            $table->unsignedSmallInteger('revision');
            $table->timestamp('locked_at');
            $table->timestamp('unlocked_at')->nullable();
            $table->foreignId('unlocked_by')->nullable()->constrained('users');
            $table->text('unlock_reason')->nullable();
            $table->unique(['judge_assignment_id', 'round_id', 'revision'], 'judge_round_locks_natural_key');
            $table->index('round_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_round_locks');
    }
};
