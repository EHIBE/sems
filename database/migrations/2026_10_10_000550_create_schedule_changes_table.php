<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_changes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_session_id')->constrained('event_sessions');
            $table->foreignId('changed_by')->constrained('users');
            $table->json('before');
            $table->json('after');
            $table->timestamp('created_at')->useCurrent();
            $table->index('event_session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_changes');
    }
};
