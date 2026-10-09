<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

enum ForfeitPolicy: string
{
    case CloseGap = 'close_gap';
    case KeepRank = 'keep_rank';
}
