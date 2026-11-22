<?php

declare(strict_types=1);

namespace App\Features\Audit\Tests\Support;

use App\Shared\Authorization\ImpersonationContext;

final readonly class FixedImpersonationContext implements ImpersonationContext
{
    public function __construct(private ?int $impersonatorId = null) {}

    public function impersonatorId(): ?int
    {
        return $this->impersonatorId;
    }
}
