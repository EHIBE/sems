<?php

declare(strict_types=1);

namespace App\Features\Coverage\DTOs;

use App\Features\Coverage\Enums\StaffRole;
use Illuminate\Support\Arr;

final readonly class SaveStaffData
{
    public function __construct(
        public ?int $id,
        public string $name,
        public StaffRole $role,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        $role = Arr::get($data, 'role');

        return new self(
            id: $id,
            name: Arr::string($data, 'name'),
            role: $role instanceof StaffRole ? $role : StaffRole::from(Arr::string($data, 'role')),
        );
    }
}
