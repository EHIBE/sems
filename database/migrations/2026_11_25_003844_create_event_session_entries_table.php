<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_session_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_session_id')->constrained('event_sessions')->cascadeOnDelete();
            $table->foreignId('event_entry_id')->constrained('event_entries')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['event_session_id', 'event_entry_id']);
            $table->index('event_entry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_session_entries');
    }
};
