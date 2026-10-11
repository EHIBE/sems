<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use Database\Factories\CategoryFactory;
use Illuminate\Support\Facades\DB;

final class EventRows
{
    public static function category(): int
    {
        return CategoryFactory::new()->createOne()->id;
    }

    public static function event(int $editionId, string $name = 'Basketball'): int
    {
        return DB::table('events')->insertGetId([
            'edition_id' => $editionId,
            'category_id' => self::category(),
            'name' => $name,
            'scoring_format' => 'rank_points',
        ]);
    }
}
