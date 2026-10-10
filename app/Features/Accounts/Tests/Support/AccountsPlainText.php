<?php

declare(strict_types=1);

namespace App\Features\Accounts\Tests\Support;

final class AccountsPlainText
{
    public static function of(string $html): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($html)));
    }
}
