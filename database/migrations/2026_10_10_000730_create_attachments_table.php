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
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('result_version_id')->nullable()->constrained('result_versions');
            $table->foreignId('forfeit_report_id')->nullable()->constrained('forfeit_reports');
            $table->string('kind');
            $table->string('disk');
            $table->string('path');
            $table->string('mime');
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->timestamp('created_at')->useCurrent();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table attachments add constraint attachments_exactly_one_parent check ((result_version_id is null) <> (forfeit_report_id is null))');
            DB::statement('alter table attachments add constraint attachments_size_limit check (size <= 1572864)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
