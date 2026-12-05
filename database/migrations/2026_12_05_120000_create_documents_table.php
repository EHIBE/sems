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
        Schema::create('documents', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 120);
            $table->string('kind', 20);
            $table->string('panel', 20)->nullable();
            $table->string('path')->unique();
            $table->string('original_name');
            $table->unsignedInteger('size');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
            $table->index(['kind', 'panel'], 'documents_kind_panel_index');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table documents add constraint documents_size_limit check (size <= 20971520)');
            DB::statement("alter table documents add constraint documents_panel_for_manuals check ((kind = 'manual') = (panel is not null))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
