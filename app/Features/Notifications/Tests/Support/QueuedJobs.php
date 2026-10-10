<?php

declare(strict_types=1);

namespace App\Features\Notifications\Tests\Support;

use LogicException;
use ReflectionClass;

final class QueuedJobs
{
    public static function backoff(object $job): mixed
    {
        return get_object_vars($job)['backoff'] ?? null;
    }

    /**
     * @return ReflectionClass<object>
     */
    public static function reflect(string $class): ReflectionClass
    {
        return class_exists($class) ? new ReflectionClass($class) : throw new LogicException("Class {$class} does not exist.");
    }
}
