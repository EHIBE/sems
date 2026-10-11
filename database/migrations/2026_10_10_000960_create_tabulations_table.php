<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tabulations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('round_id')->constrained('rounds');
            $table->string('method');
            $table->char('inputs_hash', 64);
            $table->json('output');
            $table->foreignId('result_version_id')->constrained('result_versions');
            $table->timestamp('created_at')->useCurrent();
            $table->index('round_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tabulations');
    }
};
