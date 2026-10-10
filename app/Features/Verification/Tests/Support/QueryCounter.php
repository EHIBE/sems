<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

final class QueryCounter
{
    /**
     * @param  Closure(): mixed  $work
     */
    public static function during(Closure $work): int
    {
        $count = 0;

        DB::listen(static function (QueryExecuted $query) use (&$count): void {
            $count++;
        });

        $work();

        return $count;
    }
}
