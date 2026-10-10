<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Verification\Models\Decision;
use App\Shared\Authorization\Actor;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final class PanelAccess
{
    public static function allows(string $method): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($method, Decision::class);
    }
}
