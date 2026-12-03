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
        Schema::table('deduction_reports', function (Blueprint $table): void {
            $table->foreignId('category_id')->nullable()->after('event_id')->constrained('categories');
            $table->unsignedBigInteger('event_id')->nullable()->change();
            $table->index(['edition_id', 'category_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports add constraint deduction_reports_one_target check ((event_id is null) <> (category_id is null))');
            DB::statement("alter table deduction_reports add constraint deduction_reports_category_fixed check (category_id is null or kind = 'fixed')");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports drop constraint deduction_reports_category_fixed');
            DB::statement('alter table deduction_reports drop constraint deduction_reports_one_target');
        }

        $categoryReports = DB::table('deduction_reports')->whereNotNull('category_id')->pluck('id');
        DB::table('deduction_report_photos')->whereIn('deduction_report_id', $categoryReports)->delete();
        DB::table('deduction_reports')->whereIn('id', $categoryReports)->delete();

        Schema::table('deduction_reports', function (Blueprint $table): void {
            $table->dropForeign(['category_id']);
            $table->dropIndex(['edition_id', 'category_id']);
            $table->dropColumn('category_id');
            $table->unsignedBigInteger('event_id')->nullable(false)->change();
        });
    }
};
