<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class EntryData
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $teamId,
        public string $teamCode,
        public string $teamName,
        public string $squadName,
        public ?string $label,
        public ?string $colorFill = null,
        public ?string $colorText = null,
        public ?string $colorOutline = null,
        public ?string $logoUrl = null,
    ) {}

    public function code(): string
    {
        return $this->label === null || $this->label === '' ? $this->teamCode : $this->teamCode.' ('.$this->label.')';
    }
}
