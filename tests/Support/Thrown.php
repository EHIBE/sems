<?php

declare(strict_types=1);

namespace Tests\Support;

use Closure;
use LogicException;
use Throwable;

final class Thrown
{
    /**
     * @template T of Throwable
     *
     * @param  Closure(): mixed  $attempt
     * @param  class-string<T>  $class
     * @return T
     */
    public static function by(Closure $attempt, string $class): Throwable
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
