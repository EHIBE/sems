<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Enums;

enum ReleaseOutcome: string
{
    case Idle = 'idle';
    case Released = 'released';
    case Rewritten = 'rewritten';
    case Finalized = 'finalized';
    case Republished = 'republished';
    case Cleared = 'cleared';
}
