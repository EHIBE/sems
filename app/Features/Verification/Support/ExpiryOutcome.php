<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

enum ExpiryOutcome
{
    case Released;
    case Discarded;
    case Skipped;
}
