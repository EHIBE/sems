<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('result_version_id')->constrained('result_versions');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->string('decision');
            $table->string('from_state')->nullable();
            $table->string('to_state')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index('result_version_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_decisions');
    }
};
