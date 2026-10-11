<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('edition_id')->nullable();
            $table->unsignedBigInteger('edition_scope')->storedAs('coalesce(edition_id, 0)');
            $table->string('key');
            $table->json('value');
            $table->timestamps();
            $table->unique(['edition_scope', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
