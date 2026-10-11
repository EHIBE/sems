<?php

declare(strict_types=1);

namespace App\Features\Events\Tests\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;

final readonly class FakeCurrentEdition implements CurrentEdition
{
    /**
     * @param  array<int, EditionData>  $editions
     */
    public function __construct(
        private array $editions,
        private ?int $selectedId = null,
    ) {}

    public function resolve(): ?EditionData
    {
        if ($this->selectedId !== null) {
            return $this->find($this->selectedId);
        }

        return $this->activeReal();
    }

    public function find(int $editionId): ?EditionData
    {
        foreach ($this->editions as $edition) {
            if ($edition->id === $editionId) {
                return $edition;
            }
        }

        return null;
    }

    public function activeReal(): ?EditionData
    {
        foreach ($this->editions as $edition) {
            if ($edition->kind === EditionKind::Real && $edition->status === EditionStatus::Active) {
                return $edition;
            }
        }

        return null;
    }

    public function all(): array
    {
        return $this->editions;
    }
}
