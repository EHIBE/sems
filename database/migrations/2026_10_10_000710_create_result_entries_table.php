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
        Schema::create('result_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('result_version_id')->constrained('result_versions');
            $table->foreignId('event_entry_id')->constrained('event_entries');
            $table->string('status');
            $table->unsignedSmallInteger('rank')->nullable();
            $table->decimal('raw_score', 8, 3)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['result_version_id', 'event_entry_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table result_entries add constraint result_entries_rank_matches_status check ((status = 'competing' and `rank` is not null and `rank` >= 1) or (status <> 'competing' and `rank` is null))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('result_entries');
    }
};
