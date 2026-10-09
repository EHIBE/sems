<?php

declare(strict_types=1);

namespace App\Features\Directory\Filament\Ssg\Support;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Filament\Facades\Filament;
use Illuminate\Auth\AuthenticationException;

final class PanelActor
{
    public static function current(): ActorData
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            throw new AuthenticationException;
        }

        return $user->toActorData();
    }
}
