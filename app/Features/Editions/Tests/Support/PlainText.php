<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

final class PlainText
{
    public static function of(string $html): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($html)));
    }
}
