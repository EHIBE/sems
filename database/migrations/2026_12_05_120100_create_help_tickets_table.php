<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('help_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('requester_id')->constrained('users');
            $table->string('requester_name', 120);
            $table->string('panel', 20);
            $table->string('subject', 120);
            $table->text('message');
            $table->string('status', 20)->default('open');
            $table->text('reply')->nullable();
            $table->foreignId('replied_by')->nullable()->constrained('users');
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
            $table->index('status', 'help_tickets_status_index');
            $table->index(['requester_id', 'created_at'], 'help_tickets_requester_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('help_tickets');
    }
};
