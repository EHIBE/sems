<?php

declare(strict_types=1);

namespace App\Features\Editions\Contracts;

use App\Features\Editions\DTOs\EditionData;

interface CurrentEdition
{
    public function resolve(): ?EditionData;

    public function find(int $editionId): ?EditionData;

    public function activeReal(): ?EditionData;

    /**
     * @return array<int, EditionData>
     */
    public function all(): array;
}
