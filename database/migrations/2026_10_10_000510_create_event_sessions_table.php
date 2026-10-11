<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('venue_id')->nullable()->constrained('venues');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->string('label')->nullable();
            $table->decimal('day_number', 3, 1)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['event_id', 'starts_at']);
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_sessions');
    }
};
