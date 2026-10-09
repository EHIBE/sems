<?php

declare(strict_types=1);

namespace App\Features\Scoring\Enums;

enum RoundKind: string
{
    case Informational = 'informational';
    case Judged = 'judged';
}
