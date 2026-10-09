<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

enum TiePolicy: string
{
    case Average = 'average';
    case ShareHigher = 'share_higher';
    case ShareLower = 'share_lower';
}
