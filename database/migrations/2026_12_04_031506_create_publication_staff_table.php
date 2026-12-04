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
        Schema::create('publication_staff', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('edition_id')->constrained('editions');
            $table->string('name', 80);
            $table->string('role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['edition_id', 'name', 'role'], 'publication_staff_edition_name_role_unique');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('alter table publication_staff add constraint publication_staff_name_length check (char_length(name) >= 2)');
            DB::statement("alter table publication_staff add constraint publication_staff_role_known check (role in ('writer', 'photojournalist'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('publication_staff');
    }
};
