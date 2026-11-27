<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array BUILT_IN_KINDS = ['standings', 'latest_results', 'sems_intro', 'partners', 'credits'];

    public function up(): void
    {
        Schema::create('public_slides', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20);
            $table->string('image_path', 60)->nullable();
            $table->string('image_alt', 200)->nullable();
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->unsignedInteger('position');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'position']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement("alter table public_slides add constraint public_slides_kind_known check (kind in ('standings', 'latest_results', 'sems_intro', 'partners', 'credits', 'image'))");
            DB::statement('alter table public_slides add constraint public_slides_duration_range check (duration_seconds is null or duration_seconds between 5 and 120)');
            DB::statement("alter table public_slides add constraint public_slides_image_complete check ((kind = 'image' and image_path is not null and image_alt is not null) or (kind <> 'image' and image_path is null and image_alt is null))");
        }

        foreach (self::BUILT_IN_KINDS as $index => $kind) {
            DB::table('public_slides')->insert(['kind' => $kind, 'position' => $index + 1, 'is_active' => true]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('public_slides');
    }
};
