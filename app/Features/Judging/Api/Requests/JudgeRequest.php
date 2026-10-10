<?php

declare(strict_types=1);

namespace App\Features\Judging\Api\Requests;

use App\Features\Judging\DTOs\JudgeContext;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Support\JudgeToken;
use App\Shared\Authorization\ActorData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;

abstract class JudgeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user(JudgeToken::GUARD) instanceof Judge;
    }

    public function actor(): ActorData
    {
        return $this->judge()->toActorData();
    }

    public function context(): JudgeContext
    {
        $judge = $this->judge();

        return new JudgeContext($judge->id, JudgeToken::eventId($judge) ?? throw new AuthenticationException);
    }

    private function judge(): Judge
    {
        $user = $this->user(JudgeToken::GUARD);

        if (! $user instanceof Judge) {
            throw new AuthenticationException;
        }

        return $user;
    }
}
