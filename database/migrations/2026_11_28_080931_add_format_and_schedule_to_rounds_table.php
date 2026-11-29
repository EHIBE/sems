<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rounds', function (Blueprint $table): void {
            $table->string('format')->default('ranked')->after('kind');
            $table->foreignId('venue_id')->nullable()->after('format')->constrained('venues');
            $table->timestamp('starts_at')->nullable()->after('venue_id');
            $table->timestamp('ends_at')->nullable()->after('starts_at');
            $table->decimal('day_number', 3, 1)->nullable()->after('ends_at');
            $table->index(['event_id', 'starts_at']);
            $table->index('starts_at');
        });
    }

    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropIndex(['event_id', 'starts_at']);
            $table->dropIndex(['starts_at']);
            $table->dropConstrainedForeignId('venue_id');
            $table->dropColumn(['format', 'starts_at', 'ends_at', 'day_number']);
        });
    }
};
