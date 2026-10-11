<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unlock_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judge_assignment_id')->constrained('judge_assignments');
            $table->foreignId('round_id')->constrained('rounds');
            $table->foreignId('requested_by')->constrained('users');
            $table->text('reason');
            $table->string('status');
            $table->foreignId('answered_by')->nullable()->constrained('users');
            $table->timestamp('answered_at')->nullable();
            $table->text('answer_reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unlock_requests');
    }
};
