<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standings_curtains', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->unique()->constrained('editions')->cascadeOnDelete();
            $table->string('mode', 20);
            $table->string('headline', 80);
            $table->string('message', 500)->nullable();
            $table->timestamp('reveal_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standings_curtains');
    }
};
