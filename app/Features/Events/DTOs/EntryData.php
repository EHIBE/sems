<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class EntryData
{
    public function __construct(
        public int $id,
        public int $eventId,
        public int $departmentId,
        public string $departmentCode,
        public string $departmentName,
        public string $teamName,
        public ?string $label,
        public ?string $colorFill = null,
        public ?string $colorText = null,
        public ?string $colorOutline = null,
    ) {}
}
