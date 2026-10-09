<?php

declare(strict_types=1);

namespace App\Features\Events\DTOs;

final readonly class EntryInputData
{
    public function __construct(
        public int $departmentId,
        public ?string $label = null,
    ) {}
}
