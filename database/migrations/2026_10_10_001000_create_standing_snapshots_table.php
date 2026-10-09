<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('standing_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->string('view');
            $table->timestamp('computed_at');
            $table->json('rows');
            $table->char('inputs_hash', 64);
            $table->timestamp('created_at')->useCurrent();
            $table->index(['edition_id', 'view', 'computed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('standing_snapshots');
    }
};
