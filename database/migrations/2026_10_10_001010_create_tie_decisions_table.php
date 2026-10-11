<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tie_decisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->json('department_ids');
            $table->json('decided_order');
            $table->foreignId('decided_by')->constrained('users');
            $table->text('reason');
            $table->timestamp('created_at')->useCurrent();
            $table->index('edition_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tie_decisions');
    }
};
