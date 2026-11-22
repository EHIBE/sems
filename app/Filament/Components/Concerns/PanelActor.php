<?php

declare(strict_types=1);

namespace App\Filament\Components\Concerns;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ImpersonationContext;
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

        return $user->toActorData()->impersonatedBy(resolve(ImpersonationContext::class)->impersonatorId());
    }
}
