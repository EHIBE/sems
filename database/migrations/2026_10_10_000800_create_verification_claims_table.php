<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('result_version_id')->unique()->constrained('result_versions');
            $table->foreignId('claimed_by')->constrained('users');
            $table->timestamp('claimed_at');
            $table->timestamp('expires_at');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_claims');
    }
};
