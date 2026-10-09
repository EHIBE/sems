<?php

declare(strict_types=1);

namespace App\Features\Accounts\Filament\Support;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;

final class CurrentActor
{
    public static function data(): ActorData
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            throw new AuthorizationException;
        }

        return $user->toActorData();
    }
}
