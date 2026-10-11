<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('published_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->unsignedInteger('version');
            $table->json('payload');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['edition_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('published_snapshots');
    }
};
