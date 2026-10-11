<?php

declare(strict_types=1);

namespace App\Shared\Filament;

final class EditionLabel
{
    public const string REHEARSAL = 'Rehearsal';

    public static function heading(string $title, bool $isRehearsal): string
    {
        return $isRehearsal ? $title.' ('.self::REHEARSAL.')' : $title;
    }

    public static function description(string $text, bool $isRehearsal): string
    {
        return $isRehearsal ? self::REHEARSAL.' edition. '.$text : $text;
    }
}
