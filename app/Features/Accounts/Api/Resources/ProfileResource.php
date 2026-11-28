<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Resources;

use App\Features\Accounts\DTOs\ProfileData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ProfileResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly ProfileData $profile)
    {
        parent::__construct($profile);
    }

    /**
     * @return array<string, mixed>
     */
    public static function payload(ProfileData $profile): array
    {
        return [
            'kind' => $profile->kind->value,
            'id' => $profile->id,
            'name' => $profile->name,
            'username' => $profile->username,
            'role' => $profile->role?->value,
            'must_change_password' => $profile->mustChangePassword,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [...self::payload($this->profile), 'abilities' => $this->profile->abilities];
    }
}
