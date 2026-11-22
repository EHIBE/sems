<?php

declare(strict_types=1);

namespace App\Shared\Authorization;

interface ImpersonationContext
{
    public function impersonatorId(): ?int;
}
