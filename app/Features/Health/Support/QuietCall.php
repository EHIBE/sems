<?php

declare(strict_types=1);

namespace App\Features\Health\Support;

use Closure;

final class QuietCall
{
    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $call
     * @return TResult
     */
    public static function run(Closure $call): mixed
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $call();
        } finally {
            restore_error_handler();
        }
    }
}
