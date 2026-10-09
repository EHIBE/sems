<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rounds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->string('name');
            $table->unsignedSmallInteger('sequence');
            $table->string('kind');
            $table->unsignedBigInteger('official_version_id')->nullable();
            $table->json('entry_order')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rounds');
    }
};
