<?php

declare(strict_types=1);

namespace Tests\Support;

final class CanonicalJson
{
    public static function of(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $canonical = array_map(self::of(...), $value);

        if (! array_is_list($canonical)) {
            ksort($canonical, SORT_STRING);
        }

        return $canonical;
    }
}
