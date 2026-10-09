<?php

declare(strict_types=1);

namespace App\Features\Editions\Enums;

enum EditionStatus: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Closed = 'closed';
}
