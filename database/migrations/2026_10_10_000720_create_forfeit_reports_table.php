<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forfeit_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('event_entry_id')->constrained('event_entries');
            $table->foreignId('reported_by')->constrained('users');
            $table->text('reason');
            $table->string('status');
            $table->timestamps();
            $table->index('event_id');
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forfeit_reports');
    }
};
