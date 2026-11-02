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
        Schema::create('edition_category_weights', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->foreignId('category_id')->constrained('categories');
            $table->decimal('weight', 5, 2);
            $table->timestamps();
            $table->unique(['edition_id', 'category_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'alter table edition_category_weights add constraint edition_category_weights_weight_range check ('
                .'weight > 0 and weight <= 100)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('edition_category_weights');
    }
};
