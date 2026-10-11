<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\RejectionReasons;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\VolunteerLatestData;
use App\Features\Submissions\DTOs\VolunteerResultData;
use App\Features\Submissions\DTOs\VolunteerResultsPageData;
use App\Features\Submissions\DTOs\VolunteerResultsQueryData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;

final readonly class VolunteerResultQueries
{
    private const array STAFF_ONLY_STATES = [VersionState::Draft, VersionState::Reopened, VersionState::Discarded];

    public function __construct(
        private ResultVersionReader $reader,
        private RejectionReasons $reasons,
    ) {}

    public function history(int $userId, VolunteerResultsQueryData $query): VolunteerResultsPageData
    {
        $limit = max(1, min($query->limit, VolunteerResultsQueryData::MAX_LIMIT));
        $builder = $this->reader->query()->whereIn('id', $this->visibleIds($userId));

        if ($query->since instanceof CarbonImmutable) {
            $builder->where('updated_at', '>=', $query->since->utc())->orderBy('updated_at')->orderBy('id');
        } else {
            $builder->orderByDesc('updated_at')->orderByDesc('id');
        }

        $page = $builder->cursorPaginate($limit, ['*'], 'cursor', Cursor::fromEncoded($query->cursor));

        $versions = $this->reader->mapAll($page->items());
        $reasons = $this->reasonsFor($versions);

        $items = [];
        $latestChangeAt = null;

        foreach ($page->items() as $model) {
            $items[] = new VolunteerResultData($versions[$model->id], $reasons[$model->id] ?? null);

            if (! $latestChangeAt instanceof CarbonImmutable || ($model->updated_at !== null && $model->updated_at->greaterThan($latestChangeAt))) {
                $latestChangeAt = $model->updated_at;
            }
        }

        return new VolunteerResultsPageData($items, $page->nextCursor()?->encode(), $latestChangeAt);
    }

    /**
     * @return array<int, VolunteerLatestData>
     */
    public function latestForEvent(int $eventId): array
    {
        $hidden = implode(',', array_map(static fn (VersionState $state): string => "'".$state->value."'", self::STAFF_ONLY_STATES));

        $versions = $this->reader->query()
            ->where('event_id', $eventId)
            ->whereNotIn('state', array_map(static fn (VersionState $state): string => $state->value, self::STAFF_ONLY_STATES))
            ->whereRaw("version_number = (select max(newer.version_number) from result_versions as newer where newer.event_id = result_versions.event_id and newer.scope_key = result_versions.scope_key and newer.state not in ({$hidden}))")
            ->orderBy('round_id')
            ->get();

        $mapped = $this->reader->mapAll($versions->all());
        $reasons = $this->reasonsFor($mapped);

        $latest = [];

        foreach ($mapped as $version) {
            $latest[] = new VolunteerLatestData($version->roundId, $version->versionNumber, $version->state, $reasons[$version->id] ?? null);
        }

        return $latest;
    }

    /**
     * @return Builder<ResultVersion>
     */
    private function visibleIds(int $userId): Builder
    {
        $own = ResultVersion::query()->select('id')->where('created_by', $userId);

        $hidden = array_map(static fn (VersionState $state): string => $state->value, self::STAFF_ONLY_STATES);

        $derived = ResultVersion::query()
            ->from('result_versions as later')
            ->select('later.id')
            ->whereNotIn('later.state', $hidden)
            ->whereRaw('(later.corrected = ? or later.reopened_from_id is not null)', [true])
            ->whereRaw('exists (select 1 from result_versions as own where own.event_id = later.event_id and own.scope_key = later.scope_key and own.created_by = ? and own.version_number < later.version_number)', [$userId]);

        return $own->union($derived);
    }

    /**
     * @param  array<int, ResultVersionData>  $versions
     * @return array<int, string>
     */
    private function reasonsFor(array $versions): array
    {
        $rejected = [];

        foreach ($versions as $version) {
            if ($version->state === VersionState::Rejected) {
                $rejected[] = $version->id;
            }
        }

        return $rejected === [] ? [] : $this->reasons->forVersions($rejected);
    }
}
