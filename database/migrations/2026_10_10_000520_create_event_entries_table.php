<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained('events');
            $table->foreignId('department_id')->constrained('departments');
            $table->string('label')->nullable();
            $table->string('label_key')->storedAs("coalesce(label, '')");
            $table->text('participant_names')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['event_id', 'department_id', 'label_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_entries');
    }
};
