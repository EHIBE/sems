<?php

declare(strict_types=1);

namespace App\Features\Scoring\DTOs;

use App\Features\Scoring\Enums\RoundKind;

final readonly class RoundData
{
    /**
     * @param  array<int, int>  $entryOrder  Event entry ids in performance order
     */
    public function __construct(
        public int $id,
        public int $eventId,
        public string $name,
        public int $sequence,
        public RoundKind $kind,
        public ?int $officialVersionId,
        public array $entryOrder,
    ) {}
}
