<?php

declare(strict_types=1);

namespace App\Features\Editions\Enums;

enum EditionKind: string
{
    case Real = 'real';
    case Rehearsal = 'rehearsal';
}
