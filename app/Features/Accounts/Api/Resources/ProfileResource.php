<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Resources;

use App\Features\Accounts\DTOs\ProfileData;
use App\Features\Directory\DTOs\TeamData;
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
            'team' => $profile->team instanceof TeamData ? [
                'id' => $profile->team->id,
                'code' => $profile->team->code,
                'name' => $profile->team->name,
                'squad_name' => $profile->team->squadName,
            ] : null,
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
