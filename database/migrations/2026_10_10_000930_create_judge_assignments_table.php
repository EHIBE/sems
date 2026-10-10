<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('judge_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judging_setup_id')->constrained('judging_setups');
            $table->foreignId('judge_id')->constrained('judges');
            $table->string('pin_hash');
            $table->timestamp('pin_issued_at');
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['judging_setup_id', 'judge_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('judge_assignments');
    }
};
