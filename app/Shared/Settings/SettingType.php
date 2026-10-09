<?php

declare(strict_types=1);

namespace App\Shared\Settings;

enum SettingType: string
{
    case Integer = 'integer';
    case Boolean = 'boolean';
    case String = 'string';
}
