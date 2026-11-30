<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentReleasableResults implements ReleasableResults
{
    public function __construct(private EventCatalog $events) {}

    public function dueVersionIds(int $editionId, CarbonImmutable $now): array
    {
        $ids = [];

        foreach ($this->due($editionId, $now)->orderBy('release_at')->orderBy('id')->get(['id']) as $version) {
            $ids[] = $version->id;
        }

        return $ids;
    }

    public function oldestDueSince(int $editionId, CarbonImmutable $now): ?CarbonImmutable
    {
        $oldest = $this->due($editionId, $now)->min('release_at');

        return is_string($oldest) ? CarbonImmutable::parse($oldest, 'UTC') : null;
    }

    /**
     * @return Builder<ResultVersion>
     */
    private function due(int $editionId, CarbonImmutable $now): Builder
    {
        $eventIds = array_values(array_map(
            static fn (EventData $event): int => $event->id,
            array_filter($this->events->forEdition($editionId), static fn (EventData $event): bool => $event->releasesPublicly()),
        ));

        return ResultVersion::query()
            ->whereIn('event_id', $eventIds)
            ->whereNull('round_id')
            ->whereIn('state', [VersionState::Approved->value, VersionState::Locked->value])
            ->whereNull('published_at')
            ->whereNotNull('release_at')
            ->where('release_at', '<=', $now->utc());
    }
}
