<?php

declare(strict_types=1);

namespace App\Features\Editions\Models\Casts;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/**
 * @implements CastsAttributes<CarbonImmutable, CarbonInterface|string>
 */
final class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): CarbonImmutable
    {
        if (! is_string($value)) {
            throw new InvalidArgumentException("The {$key} attribute must hold a date.");
        }

        return CarbonImmutable::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): string
    {
        if ($value instanceof CarbonInterface) {
            return $value->toDateString();
        }

        if (! is_string($value)) {
            throw new InvalidArgumentException("The {$key} attribute must be set from a date.");
        }

        return CarbonImmutable::parse($value)->toDateString();
    }
}
