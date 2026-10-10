<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

interface ActivityAware
{
    public function isActive(): bool;
}
