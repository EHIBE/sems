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
            $table->boolean('is_tiebreaker')->default(false)->after('is_conditional');
            $table->index(['event_id', 'is_tiebreaker']);
        });
    }

    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropIndex(['event_id', 'is_tiebreaker']);
            $table->dropColumn('is_tiebreaker');
        });
    }
};
