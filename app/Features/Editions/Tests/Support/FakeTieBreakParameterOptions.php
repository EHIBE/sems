<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Features\Editions\Contracts\TieBreakParameterOptions;

final readonly class FakeTieBreakParameterOptions implements TieBreakParameterOptions
{
    /**
     * @param  array<int, array<int, string>>  $eventsByEdition
     * @param  array<int, string>  $categories
     */
    public function __construct(
        private array $eventsByEdition = [],
        private array $categories = [],
    ) {}

    public function events(int $editionId): array
    {
        return $this->eventsByEdition[$editionId] ?? [];
    }

    public function categories(): array
    {
        return $this->categories;
    }

    public function eventBelongsToEdition(int $eventId, int $editionId): bool
    {
        return array_key_exists($eventId, $this->events($editionId));
    }

    public function categoryExists(int $categoryId): bool
    {
        return array_key_exists($categoryId, $this->categories);
    }
}
