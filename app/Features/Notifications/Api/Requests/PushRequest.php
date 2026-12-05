<?php

declare(strict_types=1);

namespace App\Features\Notifications\Api\Requests;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class PushRequest extends FormRequest
{
    public const int ENDPOINT_MAX_LENGTH = 2048;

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
}
