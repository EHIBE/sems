<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum ForfeitReportStatus: string
{
    case Reported = 'reported';
    case Confirmed = 'confirmed';
    case Dismissed = 'dismissed';
}
