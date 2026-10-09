<?php

declare(strict_types=1);

namespace App\Features\Accounts\Actions;

use App\Shared\Authorization\ActorData;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Sanctum\PersonalAccessToken;

final class LogoutAction
{
    public function execute(ActorData $actor, PersonalAccessToken $token): void
    {
        $owner = $token->getAttribute('tokenable_id');

        if ($actor->id === null || ! is_numeric($owner) || (int) $owner !== $actor->id) {
            throw new AuthorizationException;
        }

        $token->delete();
    }
}
