<?php

declare(strict_types=1);

namespace App\Features\Telegram\Enums;

enum ChatKind: string
{
    case Private = 'private';
    case Group = 'group';
    case Supergroup = 'supergroup';
}
