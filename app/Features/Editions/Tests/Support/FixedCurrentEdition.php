<?php

declare(strict_types=1);

namespace App\Features\Editions\Tests\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;

final readonly class FixedCurrentEdition implements CurrentEdition
{
    /**
     * @param  array<int, EditionData>  $all
     */
    public function __construct(
        private ?EditionData $resolved,
        private ?EditionData $activeReal,
        private array $all,
    ) {}

    public function resolve(): ?EditionData
    {
        return $this->resolved;
    }

    public function find(int $editionId): ?EditionData
    {
        return array_find($this->all, fn (EditionData $edition): bool => $edition->id === $editionId);
    }

    public function activeReal(): ?EditionData
    {
        return $this->activeReal;
    }

    public function all(): array
    {
        return $this->all;
    }
}
