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
        Schema::create('deliberations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->unique()->constrained('editions');
            $table->string('status', 20);
            $table->timestamp('started_at');
            $table->foreignId('started_by')->constrained('users');
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users');
            $table->text('finalize_note')->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                "alter table deliberations add constraint deliberations_status_valid check (status in ('in_deliberation', 'finalized'))"
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('deliberations');
    }
};
