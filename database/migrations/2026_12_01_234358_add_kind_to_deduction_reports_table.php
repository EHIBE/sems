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
            $table->string('kind', 20)->default('fixed')->after('round_id');
            $table->unsignedInteger('points_tenths')->nullable()->change();
            $table->unsignedSmallInteger('percent_hundredths')->nullable()->after('points_tenths');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table deduction_reports add constraint deduction_reports_kind_known check (kind in ('fixed', 'per_judge', 'percent'))");
            DB::statement("alter table deduction_reports add constraint deduction_reports_amount_matches_kind check ((kind = 'percent' and points_tenths is null and percent_hundredths between 1 and 10000) or (kind <> 'percent' and points_tenths is not null and percent_hundredths is null))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports drop constraint deduction_reports_amount_matches_kind');
            DB::statement('alter table deduction_reports drop constraint deduction_reports_kind_known');
        }

        $percentReports = DB::table('deduction_reports')->whereNull('points_tenths')->pluck('id');
        DB::table('deduction_report_photos')->whereIn('deduction_report_id', $percentReports)->delete();
        DB::table('deduction_reports')->whereIn('id', $percentReports)->delete();

        Schema::table('deduction_reports', function (Blueprint $table): void {
            $table->dropColumn(['kind', 'percent_hundredths']);
            $table->unsignedInteger('points_tenths')->nullable(false)->change();
        });
    }
};
