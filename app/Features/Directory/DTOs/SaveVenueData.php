<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

use Illuminate\Support\Arr;

final readonly class SaveVenueData
{
    public function __construct(
        public ?int $id,
        public string $name,
        public ?string $notes,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        $notes = Arr::get($data, 'notes');

        return new self(
            id: $id,
            name: Arr::string($data, 'name'),
            notes: is_string($notes) && $notes !== '' ? $notes : null,
        );
    }
}
