<?php

declare(strict_types=1);

namespace App\Features\Accounts\Support;

use App\Shared\Authorization\ImpersonationContext;
use STS\FilamentImpersonate\ImpersonateManager;

final readonly class PluginImpersonationContext implements ImpersonationContext
{
    public function __construct(private ImpersonateManager $impersonation) {}

    public function impersonatorId(): ?int
    {
        $impersonatorId = $this->impersonation->getImpersonatorId();

        return is_numeric($impersonatorId) ? (int) $impersonatorId : null;
    }
}
