<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\Enums\ResultView;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Database\Eloquent\Builder;

final readonly class EloquentOfficialResults implements OfficialResults
{
    private const int DEFAULT_NOTE_HOURS = 24;

    public function __construct(
        private ResultVersionReader $reader,
        private Clock $clock,
        private Repository $config,
    ) {}

    public function forEvents(array $eventIds, ResultView $view): array
    {
        if ($eventIds === []) {
            return [];
        }

        return match ($view) {
            ResultView::Official => $this->official($eventIds),
            ResultView::Projected => $this->projected($eventIds),
            ResultView::Released => $this->released($eventIds),
        };
    }

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, OfficialResultData>
     */
    private function official(array $eventIds): array
    {
        $results = [];

        foreach ($this->newestFirst($eventIds, [VersionState::Approved, VersionState::Locked]) as $eventId => $versions) {
            $results[$eventId] = $this->map($versions[0]);
        }

        return $results;
    }

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, OfficialResultData>
     */
    private function projected(array $eventIds): array
    {
        $results = [];

        $grouped = $this->newestFirst($eventIds, [VersionState::Approved, VersionState::Locked, VersionState::Submitted, VersionState::UnderReview]);

        foreach ($grouped as $eventId => $versions) {
            $results[$eventId] = $this->map($this->preferOfficial($versions));
        }

        return $results;
    }

    /**
     * @param  array<int, int>  $eventIds
     * @return array<int, OfficialResultData>
     */
    private function released(array $eventIds): array
    {
        $results = [];
        $now = $this->clock->now();

        foreach ($this->newestFirst($eventIds, null, published: true) as $eventId => $versions) {
            $newest = $versions[0];
            $previous = $versions[1] ?? null;

            $results[$eventId] = $this->map(
                $newest,
                $previous instanceof ResultVersion && $this->isNoteDue($newest, $now) ? $previous : null,
            );
        }

        return $results;
    }

    /**
     * @param  list<ResultVersion>  $versions
     */
    private function preferOfficial(array $versions): ResultVersion
    {
        foreach ($versions as $version) {
            if ($version->state->isOfficial()) {
                return $version;
            }
        }

        return $versions[0];
    }

    private function isNoteDue(ResultVersion $newest, CarbonImmutable $now): bool
    {
        if (! $this->isCorrection($newest) || $newest->published_at === null) {
            return false;
        }

        return $now->lessThan($newest->published_at->addHours($this->noteHours()));
    }

    private function isCorrection(ResultVersion $version): bool
    {
        return $version->corrected || $version->reopened_from_id !== null;
    }

    private function noteHours(): int
    {
        $hours = $this->config->get('sems.public_snapshot.correction_note_hours');

        return is_int($hours) && $hours > 0 ? $hours : self::DEFAULT_NOTE_HOURS;
    }

    private function map(ResultVersion $version, ?ResultVersion $previous = null): OfficialResultData
    {
        return new OfficialResultData(
            eventId: $version->event_id,
            versionId: $version->id,
            versionNumber: $version->version_number,
            state: $version->state,
            corrected: $this->isCorrection($version),
            approvedAt: $version->approved_at,
            releaseAt: $version->release_at,
            publishedAt: $version->published_at,
            entries: $this->reader->entries($version),
            previousPublishedEntries: $previous instanceof ResultVersion ? $this->reader->entries($previous) : [],
        );
    }

    /**
     * @param  array<int, int>  $eventIds
     * @param  list<VersionState>|null  $states
     * @return array<int, list<ResultVersion>> Final-ranking versions of each event, newest first
     */
    private function newestFirst(array $eventIds, ?array $states, bool $published = false): array
    {
        $query = $this->finalRankings($eventIds);

        if ($states !== null) {
            $query->whereIn('state', array_map(static fn (VersionState $state): string => $state->value, $states));
        }

        if ($published) {
            $query->whereNotNull('published_at');
        }

        $grouped = [];

        foreach ($query->orderByDesc('version_number')->orderByDesc('id')->get() as $version) {
            $grouped[$version->event_id][] = $version;
        }

        return $grouped;
    }

    /**
     * @param  array<int, int>  $eventIds
     * @return Builder<ResultVersion>
     */
    private function finalRankings(array $eventIds): Builder
    {
        return ResultVersion::query()
            ->with('entries')
            ->whereIn('event_id', $eventIds)
            ->whereNull('round_id');
    }
}
