<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum ResultView: string
{
    case Official = 'official';
    case Projected = 'projected';
    case Released = 'released';
}
