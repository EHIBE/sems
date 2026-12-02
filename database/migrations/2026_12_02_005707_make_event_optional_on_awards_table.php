<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('awards', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('award_winners')->whereIn('award_id', DB::table('awards')->whereNull('event_id')->select('id'))->delete();
        DB::table('awards')->whereNull('event_id')->delete();

        Schema::table('awards', function (Blueprint $table): void {
            $table->foreignId('event_id')->nullable(false)->change();
        });
    }
};
