<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use Closure;
use LogicException;
use Throwable;

final class Attempt
{
    /**
     * @template TFailure of Throwable
     *
     * @param  Closure(): void  $attempt
     * @param  class-string<TFailure>  $class
     * @return TFailure
     */
    public static function failing(Closure $attempt, string $class): Throwable
    {
        try {
            $attempt();
        } catch (Throwable $throwable) {
            if ($throwable instanceof $class) {
                return $throwable;
            }

            throw $throwable;
        }

        throw new LogicException('Expected '.$class.' but nothing was thrown.');
    }
}
