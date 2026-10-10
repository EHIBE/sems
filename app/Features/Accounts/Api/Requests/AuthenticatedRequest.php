<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Requests;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\TokenBearer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Laravel\Sanctum\PersonalAccessToken;

abstract class AuthenticatedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Actor;
    }

    public function actor(): ActorData
    {
        $user = $this->user();

        if (! $user instanceof Actor) {
            throw new AuthenticationException;
        }

        return $user->toActorData();
    }

    public function accessToken(): PersonalAccessToken
    {
        $user = $this->user();
        $token = $user instanceof TokenBearer ? $user->currentAccessToken() : null;

        if (! $token instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }

        return $token;
    }

    /**
     * @return array<int, string>
     */
    public function abilities(): array
    {
        $abilities = $this->accessToken()->getAttribute('abilities');
        $names = [];

        if (! is_array($abilities)) {
            return $names;
        }

        foreach ($abilities as $ability) {
            if (is_string($ability)) {
                $names[] = $ability;
            }
        }

        return $names;
    }
}
