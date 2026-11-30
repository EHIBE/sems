<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deduction_report_photos', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('deduction_report_id')->constrained('deduction_reports');
            $table->string('disk');
            $table->string('path')->unique();
            $table->string('mime');
            $table->unsignedInteger('size');
            $table->char('sha256', 64);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deduction_report_photos');
    }
};
