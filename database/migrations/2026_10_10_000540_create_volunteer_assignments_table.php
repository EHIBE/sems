<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteer_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('user_id')->constrained('users');
            $table->boolean('is_primary')->default(false);
            $table->unsignedTinyInteger('primary_slot')
                ->nullable()
                ->storedAs('case when is_primary then 1 else null end');
            $table->timestamps();
            $table->unique(['event_id', 'user_id']);
            $table->unique(['event_id', 'primary_slot']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_assignments');
    }
};
