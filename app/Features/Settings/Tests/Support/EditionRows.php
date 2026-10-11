<?php

declare(strict_types=1);

namespace App\Features\Settings\Tests\Support;

use Illuminate\Support\Facades\DB;

final class EditionRows
{
    public static function insert(string $name = 'Rehearsal edition'): int
    {
        return DB::table('editions')->insertGetId([
            'name' => $name,
            'year' => 2026,
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-01-02',
            'status' => 'draft',
            'kind' => 'rehearsal',
        ]);
    }
}
