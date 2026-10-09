<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class VolunteerRequest extends FormRequest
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
}
