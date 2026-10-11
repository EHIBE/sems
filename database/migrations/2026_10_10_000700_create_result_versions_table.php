<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('result_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('round_id')->nullable()->constrained('rounds');
            $table->unsignedBigInteger('scope_key')->storedAs('coalesce(round_id, 0)');
            $table->unsignedInteger('version_number');
            $table->string('state');
            $table->boolean('corrected')->default(false);
            $table->uuid('client_uuid')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->text('remarks')->nullable();
            $table->timestamp('client_created_at')->nullable();
            $table->unsignedTinyInteger('photos_expected')->default(0);
            $table->foreignId('reopened_from_id')->nullable()->constrained('result_versions');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('release_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'scope_key', 'version_number']);
            $table->index(['state', 'submitted_at']);
            $table->index(['release_at', 'published_at']);
            $table->index(['created_by', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('result_versions');
    }
};
