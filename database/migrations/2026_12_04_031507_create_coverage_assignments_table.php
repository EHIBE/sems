<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('coverage_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('rounds')->cascadeOnDelete();
            $table->foreignId('publication_staff_id')->constrained('publication_staff');
            $table->timestamps();
            $table->unique(['round_id', 'publication_staff_id'], 'coverage_assignments_round_staff_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coverage_assignments');
    }
};
