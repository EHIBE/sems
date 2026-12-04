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
            $table->string('direction', 20)->default('deduction')->after('edition_id');
            $table->index(['edition_id', 'direction', 'status']);
        });

        Schema::table('additions', function (Blueprint $table): void {
            $table->foreignId('deduction_report_id')->nullable()->after('event_id')->constrained('deduction_reports');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports drop constraint deduction_reports_one_target');
            DB::statement("alter table deduction_reports add constraint deduction_reports_direction_known check (direction in ('deduction', 'addition'))");
            DB::statement("alter table deduction_reports add constraint deduction_reports_one_target check ((direction = 'addition' and category_id is null and kind = 'fixed') or (direction = 'deduction' and (event_id is null) <> (category_id is null)))");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports drop constraint deduction_reports_one_target');
            DB::statement('alter table deduction_reports drop constraint deduction_reports_direction_known');
        }

        $additionReports = DB::table('deduction_reports')->where('direction', 'addition')->pluck('id');
        DB::table('additions')->whereIn('deduction_report_id', $additionReports)->update(['deduction_report_id' => null]);

        Schema::table('additions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deduction_report_id');
        });

        DB::table('deduction_report_photos')->whereIn('deduction_report_id', $additionReports)->delete();
        DB::table('deduction_reports')->whereIn('id', $additionReports)->delete();

        Schema::table('deduction_reports', function (Blueprint $table): void {
            $table->dropIndex(['edition_id', 'direction', 'status']);
            $table->dropColumn('direction');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table deduction_reports add constraint deduction_reports_one_target check ((event_id is null) <> (category_id is null))');
        }
    }
};
