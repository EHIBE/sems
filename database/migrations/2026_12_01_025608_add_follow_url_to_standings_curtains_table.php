<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('standings_curtains', function (Blueprint $table): void {
            $table->string('follow_url', 255)->nullable()->after('reveal_at');
        });
    }

    public function down(): void
    {
        Schema::table('standings_curtains', function (Blueprint $table): void {
            $table->dropColumn('follow_url');
        });
    }
};
