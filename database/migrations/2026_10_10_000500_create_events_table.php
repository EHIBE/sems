<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('category_id')->constrained('categories');
            $table->string('name');
            $table->string('scoring_format');
            $table->boolean('is_scored')->default(true);
            $table->boolean('is_judged')->default(false);
            $table->string('tie_policy')->default('average');
            $table->string('forfeit_policy')->default('close_gap');
            $table->string('round_rule')->default('none');
            $table->unsignedSmallInteger('release_delay_override')->nullable();
            $table->unsignedBigInteger('official_version_id')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['edition_id', 'name']);
            $table->index(['edition_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
