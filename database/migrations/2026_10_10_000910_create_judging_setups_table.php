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
        Schema::create('judging_setups', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->unique()->constrained('events');
            $table->string('method')->default('unset');
            $table->decimal('scale_min', 8, 3)->nullable();
            $table->decimal('scale_max', 8, 3)->nullable();
            $table->decimal('scale_step', 8, 3)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table judging_setups add constraint judging_setups_scale_valid check ((scale_min is null and scale_max is null and scale_step is null) or (scale_min is not null and scale_max is not null and scale_step is not null and scale_max > scale_min and scale_step > 0))');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('judging_setups');
    }
};
