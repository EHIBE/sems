<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\Enums\ResultView;
use Carbon\CarbonImmutable;

final readonly class UnpublishedApprovedResults implements EditionCloseGuard
{
    public function __construct(
        private EventCatalog $events,
        private OfficialResults $results,
    ) {}

    public function unpublishedResults(int $editionId): int
    {
        $eventIds = array_map(
            static fn (EventData $event): int => $event->id,
            $this->events->forEdition($editionId),
        );

        $waiting = array_filter(
            $this->results->forEvents($eventIds, ResultView::Official),
            static fn (OfficialResultData $result): bool => ! $result->publishedAt instanceof CarbonImmutable,
        );

        return count($waiting);
    }
}
