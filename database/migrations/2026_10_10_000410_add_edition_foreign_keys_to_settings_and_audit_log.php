<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->foreign('edition_id')->references('id')->on('editions');
        });

        Schema::table('audit_log', function (Blueprint $table): void {
            $table->foreign('edition_id')->references('id')->on('editions');
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table): void {
            $table->dropForeign(['edition_id']);
        });

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropForeign(['edition_id']);
        });
    }
};
