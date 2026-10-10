<?php

declare(strict_types=1);

namespace App\Features\Notifications\DTOs;

final readonly class LinkTarget
{
    public function __construct(
        public ?int $versionId = null,
        public ?int $eventId = null,
        public ?int $roundId = null,
        public ?int $subjectId = null,
    ) {}

    public function subject(): ?int
    {
        return $this->subjectId ?? $this->versionId ?? $this->eventId;
    }
}
