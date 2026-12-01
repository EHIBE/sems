<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curtain_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->unique()->constrained('editions')->cascadeOnDelete();
            $table->boolean('hide_after_last_event')->default(false);
            $table->string('hide_at', 5)->nullable();
            $table->string('mode', 20);
            $table->string('headline', 80);
            $table->string('message', 500)->nullable();
            $table->string('follow_url', 255)->nullable();
            $table->date('last_hidden_on')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('curtain_schedules');
    }
};
