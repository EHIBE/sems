<?php

declare(strict_types=1);

namespace App\Features\Standings\DTOs;

final readonly class StandingTeamInput
{
    public function __construct(
        public int $id,
        public string $code,
        public string $name,
        public string $squadName,
        public ?string $colorFill,
        public ?string $colorText,
        public ?string $colorOutline,
    ) {}
}
