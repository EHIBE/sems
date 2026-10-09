<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('editions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->smallInteger('year');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status');
            $table->string('kind');
            $table->unsignedSmallInteger('release_delay_minutes')->default(120);
            $table->unsignedTinyInteger('active_real_slot')
                ->nullable()
                ->storedAs("case when kind = 'real' and status = 'active' then 1 else null end")
                ->unique();
            $table->timestamps();
            $table->index(['kind', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('editions');
    }
};
