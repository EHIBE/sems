<?php

declare(strict_types=1);

namespace App\Features\Health\Tests\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use Carbon\CarbonImmutable;

final readonly class FixedEditions implements CurrentEdition
{
    private function __construct(private ?EditionData $active) {}

    public static function withActive(int $id = 1): self
    {
        return new self(new EditionData(
            id: $id,
            name: 'Intramurals 2026',
            year: 2026,
            startsOn: CarbonImmutable::parse('2026-12-12', 'UTC'),
            endsOn: CarbonImmutable::parse('2026-12-19', 'UTC'),
            status: EditionStatus::Active,
            kind: EditionKind::Real,
            releaseDelayMinutes: 120,
        ));
    }

    public static function none(): self
    {
        return new self(null);
    }

    public function resolve(): ?EditionData
    {
        return $this->active;
    }

    public function find(int $editionId): ?EditionData
    {
        return $this->active instanceof EditionData && $this->active->id === $editionId ? $this->active : null;
    }

    public function activeReal(): ?EditionData
    {
        return $this->active;
    }

    /**
     * @return array<int, EditionData>
     */
    public function all(): array
    {
        return $this->active instanceof EditionData ? [$this->active] : [];
    }

    public function publicCandidates(): array
    {
        return array_values($this->all());
    }
}
