<?php

declare(strict_types=1);

namespace App\Features\Health\Filament\Support;

use App\Features\Health\DTOs\HealthCardData;
use App\Shared\Authorization\Actor;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final class HealthPageAccess
{
    public static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, HealthCardData::class);
    }
}
