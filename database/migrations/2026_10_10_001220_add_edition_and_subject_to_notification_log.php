<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_log', function (Blueprint $table): void {
            $table->unsignedBigInteger('edition_id')->nullable()->after('id');
            $table->unsignedBigInteger('subject_id')->nullable()->after('recipient_id');
            $table->index(['edition_id', 'created_at']);
        });

        Schema::table('notification_log', function (Blueprint $table): void {
            $table->foreign('edition_id')->references('id')->on('editions');
        });
    }

    public function down(): void
    {
        Schema::table('notification_log', function (Blueprint $table): void {
            $table->dropForeign(['edition_id']);
            $table->dropIndex(['edition_id', 'created_at']);
            $table->dropColumn(['edition_id', 'subject_id']);
        });
    }
};
