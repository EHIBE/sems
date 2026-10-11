<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

final class SummaryText
{
    public const int REASON_LIMIT = 200;

    public const int ALERT_LIMIT = 280;

    public const int CHANGES_SHOWN = 5;

    public const int CHANGE_LINE_LIMIT = 60;

    private const string OVERFLOW_PATTERN = '/^and (\d+) more$/';

    public static function scope(?int $roundId): string
    {
        return $roundId === null ? 'final ranking' : 'round result';
    }

    public static function excerpt(string $text, int $limit): string
    {
        $singleLine = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        if (mb_strlen($singleLine) <= $limit) {
            return $singleLine;
        }

        return rtrim(mb_substr($singleLine, 0, $limit - 3)).'...';
    }

    public static function count(int $amount, string $singular, string $plural): string
    {
        return $amount.' '.($amount === 1 ? $singular : $plural);
    }

    /**
     * @param  list<string>  $lines
     */
    public static function changes(array $lines, int $shown = self::CHANGES_SHOWN): string
    {
        $visible = [];
        $overflow = 0;

        foreach ($lines as $line) {
            $clean = self::excerpt($line, self::CHANGE_LINE_LIMIT);

            if ($clean === '') {
                continue;
            }

            if (preg_match(self::OVERFLOW_PATTERN, $clean, $parts) === 1) {
                $overflow += (int) $parts[1];

                continue;
            }

            $visible[] = $clean;
        }

        $hidden = max(0, count($visible) - $shown) + $overflow;
        $listed = array_slice($visible, 0, $shown);

        if ($hidden > 0) {
            $listed[] = 'and '.$hidden.' more';
        }

        return implode('; ', $listed);
    }
}
