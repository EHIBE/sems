<?php

declare(strict_types=1);

namespace App\Filament\Components\Concerns;

use App\Features\PublicRanking\Models\PublishedSnapshot;
use App\Shared\Authorization\Actor;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;

final class ReleaseWidgetAccess
{
    public static function allows(string $ability): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows($ability, PublishedSnapshot::class);
    }
}
