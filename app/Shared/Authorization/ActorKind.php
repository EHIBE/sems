<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

enum ActorKind: string
{
    case User = 'user';
    case Judge = 'judge';
    case System = 'system';
}
