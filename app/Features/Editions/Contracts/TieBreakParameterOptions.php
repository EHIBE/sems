<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

interface TieBreakParameterOptions
{
    /**
     * @return array<int, string>
     */
    public function events(int $editionId): array;

    /**
     * @return array<int, string>
     */
    public function categories(): array;

    public function eventBelongsToEdition(int $eventId, int $editionId): bool;

    public function categoryExists(int $categoryId): bool;
}
