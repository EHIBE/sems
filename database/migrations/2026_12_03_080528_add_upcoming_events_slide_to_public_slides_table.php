<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const string KIND = 'upcoming_events';

    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table public_slides drop constraint public_slides_kind_known');
            DB::statement("alter table public_slides add constraint public_slides_kind_known check (kind in ('standings', 'latest_results', 'upcoming_events', 'sems_intro', 'partners', 'credits', 'image'))");
        }

        if (DB::table('public_slides')->where('kind', self::KIND)->exists()) {
            return;
        }

        $position = DB::table('public_slides')->max('position');

        DB::table('public_slides')->insert([
            'kind' => self::KIND,
            'position' => (is_numeric($position) ? (int) $position : 0) + 1,
            'is_active' => true,
        ]);
    }

    public function down(): void
    {
        DB::table('public_slides')->where('kind', self::KIND)->delete();

        if (DB::getDriverName() === 'mysql') {
            DB::statement('alter table public_slides drop constraint public_slides_kind_known');
            DB::statement("alter table public_slides add constraint public_slides_kind_known check (kind in ('standings', 'latest_results', 'sems_intro', 'partners', 'credits', 'image'))");
        }
    }
};
