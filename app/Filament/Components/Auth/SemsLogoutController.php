<?php

declare(strict_types=1);

namespace App\Filament\Components\Auth;

use Filament\Auth\Http\Controllers\LogoutController;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use STS\FilamentImpersonate\ImpersonateManager;

final class SemsLogoutController extends LogoutController
{
    public function __construct(private readonly ImpersonateManager $impersonation) {}

    public function __invoke(): LogoutResponse
    {
        if ($this->impersonation->isImpersonating()) {
            $this->impersonation->leave();
        }

        return parent::__invoke();
    }
}
