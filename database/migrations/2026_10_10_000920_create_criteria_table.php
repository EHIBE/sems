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
        Schema::create('criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('judging_setup_id')->constrained('judging_setups');
            $table->string('name');
            $table->decimal('weight', 5, 2);
            $table->unsignedSmallInteger('sequence');
            $table->timestamps();
            $table->unique(['judging_setup_id', 'sequence']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table criteria add constraint criteria_weight_range check (weight > 0 and weight <= 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('criteria');
    }
};
