<?php

declare(strict_types=1);

namespace App\Filament\Components\Concerns;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ImpersonationContext;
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

        return $user->toActorData()->impersonatedBy(resolve(ImpersonationContext::class)->impersonatorId());
    }
}
