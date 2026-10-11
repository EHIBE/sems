<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

use Illuminate\Support\Arr;

final readonly class SaveDepartmentData
{
    public function __construct(
        public ?int $id,
        public string $code,
        public string $name,
        public string $teamName,
        public string $colorFill,
        public string $colorText,
        public ?string $colorOutline,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromForm(array $data, ?int $id = null): self
    {
        $colorOutline = Arr::get($data, 'color_outline');

        return new self(
            id: $id,
            code: Arr::string($data, 'code'),
            name: Arr::string($data, 'name'),
            teamName: Arr::string($data, 'team_name'),
            colorFill: Arr::string($data, 'color_fill'),
            colorText: Arr::string($data, 'color_text'),
            colorOutline: is_string($colorOutline) && $colorOutline !== '' ? $colorOutline : null,
        );
    }
}
