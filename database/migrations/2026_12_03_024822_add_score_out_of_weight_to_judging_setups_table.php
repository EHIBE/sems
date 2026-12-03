<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('judging_setups', function (Blueprint $table): void {
            $table->boolean('score_out_of_weight')->default(false)->after('scale_step');
        });
    }

    public function down(): void
    {
        Schema::table('judging_setups', function (Blueprint $table): void {
            $table->dropColumn('score_out_of_weight');
        });
    }
};
