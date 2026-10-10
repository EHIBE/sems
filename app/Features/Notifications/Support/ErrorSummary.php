<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use PDOException;
use Throwable;

final class ErrorSummary
{
    public const int LIMIT = 500;

    public static function of(Throwable $exception): string
    {
        if ($exception instanceof PDOException) {
            return self::trim(class_basename($exception).': database error '.$exception->getCode());
        }

        return self::trim(class_basename($exception).': '.$exception->getMessage());
    }

    public static function trim(string $text): string
    {
        $withoutLinks = preg_replace('#https?://\S+#i', '[url]', $text) ?? $text;
        $singleLine = preg_replace('/\s+/', ' ', $withoutLinks) ?? $withoutLinks;

        return mb_substr(trim($singleLine), 0, self::LIMIT);
    }
}
