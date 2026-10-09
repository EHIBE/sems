<?php

declare(strict_types=1);

namespace App\Features\Events\Api\Requests;

use App\Features\Events\Enums\VolunteerBucket;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ListVolunteerAssignmentsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof Actor;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'bucket' => ['sometimes', 'string', Rule::enum(VolunteerBucket::class)],
        ];
    }

    public function actor(): ActorData
    {
        $user = $this->user();

        if (! $user instanceof Actor) {
            throw new AuthenticationException;
        }

        return $user->toActorData();
    }

    public function bucket(): ?VolunteerBucket
    {
        $bucket = $this->validated('bucket');

        return is_string($bucket) ? VolunteerBucket::tryFrom($bucket) : null;
    }
}
