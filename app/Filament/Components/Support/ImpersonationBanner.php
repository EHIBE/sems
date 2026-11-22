<?php

declare(strict_types=1);

namespace App\Filament\Components\Support;

use App\Features\Accounts\Models\User;
use App\Shared\Settings\BrandingLabel;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use STS\FilamentImpersonate\ImpersonateManager;

final class ImpersonationBanner
{
    /**
     * @return array{target: string, role: string, impersonator: string, leaveUrl: string}|null
     */
    public static function data(): ?array
    {
        $impersonation = resolve(ImpersonateManager::class);

        if (! $impersonation->isImpersonating()) {
            return null;
        }

        try {
            $target = Filament::auth()->user();
            $impersonator = $impersonation->getImpersonator();
        } catch (QueryException $queryException) {
            report($queryException);

            return null;
        }

        if (! $target instanceof User || ! $impersonator instanceof User) {
            return null;
        }

        return [
            'target' => $target->name,
            'role' => BrandingLabel::role($target->role),
            'impersonator' => $impersonator->name,
            'leaveUrl' => route('filament-impersonate.leave'),
        ];
    }
}
