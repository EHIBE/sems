<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

final class DemoUuid
{
    public static function for(string ...$parts): string
    {
        $hex = hash('sha256', DemoScenario::EDITION_NAME.'|'.implode('|', $parts));
        $variant = dechex(8 + (hexdec($hex[16]) % 4));

        return substr($hex, 0, 8).'-'.substr($hex, 8, 4).'-4'.substr($hex, 13, 3).'-'.$variant.substr($hex, 17, 3).'-'.substr($hex, 20, 12);
    }
}
