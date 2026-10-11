<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table): void {
            $table->foreign('official_version_id')->references('id')->on('result_versions');
        });

        Schema::table('rounds', function (Blueprint $table): void {
            $table->foreign('official_version_id')->references('id')->on('result_versions');
        });
    }

    public function down(): void
    {
        Schema::table('rounds', function (Blueprint $table): void {
            $table->dropForeign(['official_version_id']);
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->dropForeign(['official_version_id']);
        });
    }
};
