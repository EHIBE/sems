<?php

declare(strict_types=1);

namespace App\Features\Directory\DTOs;

final readonly class TeamData
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $squadName,
        public string $colorFill,
        public string $colorText,
        public ?string $colorOutline,
        public ?string $logoPath,
    ) {}

    public function logoUrl(): ?string
    {
        if ($this->logoPath === null || preg_match('/\Aimages\/teams\/[a-z0-9-]+\.webp\z/', $this->logoPath) !== 1) {
            return null;
        }

        return '/'.$this->logoPath;
    }
}
