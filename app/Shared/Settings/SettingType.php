<?php

declare(strict_types=1);

namespace App\Shared\Settings;

enum SettingType: string
{
    case Integer = 'integer';
    case Boolean = 'boolean';
    case String = 'string';
    case Colour = 'colour';
    case Image = 'image';

    public function isText(): bool
    {
        return in_array($this, [self::String, self::Colour, self::Image], true);
    }
}
