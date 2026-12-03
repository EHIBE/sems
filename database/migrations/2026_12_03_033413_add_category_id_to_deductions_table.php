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
        Schema::table('deductions', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('event_id')->constrained('categories');
            $table->unsignedBigInteger('event_id')->nullable()->change();
            $table->index(['edition_id', 'category_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deductions add constraint deductions_one_target check ((event_id is null) <> (category_id is null))');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deductions drop constraint deductions_one_target');
        }

        DB::table('deductions')->whereNotNull('category_id')->delete();

        Schema::table('deductions', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->index('edition_id');
            $table->dropIndex(['edition_id', 'category_id']);
            $table->dropColumn('category_id');
            $table->unsignedBigInteger('event_id')->nullable(false)->change();
        });
    }
};
