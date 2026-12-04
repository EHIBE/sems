<?php

declare(strict_types=1);

namespace App\Features\Coverage\Actions;

use App\Features\Coverage\Models\RoundEditorialStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;

#[PurgeOrder(21)]
final readonly class PurgeEditorialStatusAction implements RehearsalPurger
{
    public function __construct(private EventCatalog $events, private RoundCatalog $rounds) {}

    public function execute(int $editionId): void
    {
        $roundIds = [];

        foreach ($this->rounds->forEvents($this->events->allIdsForEdition($editionId)) as $rounds) {
            array_push($roundIds, ...array_map(static fn (RoundData $round): int => $round->id, array_values($rounds)));
        }

        foreach (array_chunk($roundIds, 500) as $chunk) {
            RoundEditorialStatus::query()->whereIn('round_id', $chunk)->delete();
        }
    }
}
