<?php

declare(strict_types=1);

namespace App\Features\Accounts\Api\Resources;

use App\Features\Accounts\DTOs\ProfileData;
use App\Features\Directory\DTOs\DepartmentData;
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
            'department' => $profile->department instanceof DepartmentData ? [
                'id' => $profile->department->id,
                'code' => $profile->department->code,
                'name' => $profile->department->name,
                'team_name' => $profile->department->teamName,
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
