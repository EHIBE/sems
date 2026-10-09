<?php

declare(strict_types=1);

namespace App\Features\Events\Enums;

enum VolunteerBucket: string
{
    case Today = 'today';
    case Upcoming = 'upcoming';
    case Finished = 'finished';
}
