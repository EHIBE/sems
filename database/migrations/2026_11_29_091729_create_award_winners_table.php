<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('award_winners', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('award_id')->constrained('awards');
            $table->foreignId('team_id')->constrained('teams');
            $table->foreignId('deliberation_id')->constrained('deliberations');
            $table->foreignId('addition_id')->nullable()->unique()->constrained('additions');
            $table->string('winner_name', 100);
            $table->date('awarded_on');
            $table->foreignId('recorded_by')->constrained('users');
            $table->unsignedBigInteger('active_key')->nullable()->unique();
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('removed_by')->nullable()->constrained('users');
            $table->string('removal_reason', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('award_winners');
    }
};
