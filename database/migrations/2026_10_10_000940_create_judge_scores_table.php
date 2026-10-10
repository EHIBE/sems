<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judge_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judge_assignment_id')->constrained('judge_assignments');
            $table->foreignId('round_id')->constrained('rounds');
            $table->foreignId('event_entry_id')->constrained('event_entries');
            $table->foreignId('criterion_id')->constrained('criteria');
            $table->unsignedSmallInteger('revision')->default(1);
            $table->decimal('value', 8, 3);
            $table->timestamps();
            $table->unique(['judge_assignment_id', 'round_id', 'event_entry_id', 'criterion_id', 'revision'], 'judge_scores_natural_key');
            $table->index(['round_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_scores');
    }
};
