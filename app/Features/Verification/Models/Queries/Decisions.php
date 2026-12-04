<?php

declare(strict_types=1);

namespace App\Features\Verification\Models\Queries;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\DTOs\DecisionData;
use App\Features\Verification\DTOs\DecisionFeedRowData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Models\Decision;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class Decisions
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    private const int HISTORY_LIMIT = 200;

    private const int TREND_LIMIT = 5000;

    public function __construct(private ResultVersions $versions) {}

    /**
     * @param  array<int, int>  $versionIds
     * @return list<DecisionData> Oldest first
     */
    public function forVersions(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        $decisions = [];

        foreach (Decision::query()->whereIn('result_version_id', array_values($versionIds))->orderByDesc('id')->limit(self::HISTORY_LIMIT)->get() as $decision) {
            $decisions[] = $decision->toData();
        }

        return array_reverse($decisions);
    }

    /**
     * @param  array<int, int>  $eventIds
     * @param  list<VerificationDecision>  $kinds
     * @return list<DecisionData> The decisions of those kinds made at or after the moment, oldest first, at most TREND_LIMIT
     */
    public function since(array $eventIds, CarbonImmutable $from, array $kinds): array
    {
        $versionIds = $eventIds === [] || $kinds === [] ? [] : $this->versions->idsForEvents($eventIds);

        if ($versionIds === []) {
            return [];
        }

        $decisions = [];

        $query = Decision::query()
            ->whereIn('result_version_id', array_values($versionIds))
            ->whereIn('decision', array_map(static fn (VerificationDecision $kind): string => $kind->value, $kinds))
            ->where('created_at', '>=', $from)
            ->orderBy('id')
            ->limit(self::TREND_LIMIT);

        foreach ($query->get() as $decision) {
            $decisions[] = $decision->toData();
        }

        return $decisions;
    }

    /**
     * @param  array<int, int>  $eventIds
     * @param  list<VerificationDecision>  $only  Keeps these kinds of decision, every kind when empty
     * @return LengthAwarePaginator<int, DecisionFeedRowData> Newest first
     */
    public function feed(array $eventIds, int $page, int $perPage, array $only = []): LengthAwarePaginator
    {
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));
        $page = max(1, $page);
        $versionIds = $eventIds === [] ? [] : $this->versions->idsForEvents($eventIds);

        if ($versionIds === []) {
            return new LengthAwarePaginator([], 0, $perPage, $page);
        }

        $query = Decision::query()->whereIn('result_version_id', $versionIds);

        if ($only !== []) {
            $query->whereIn('decision', array_map(static fn (VerificationDecision $decision): string => $decision->value, $only));
        }

        $paginator = $query->orderByDesc('id')->paginate($perPage, ['*'], 'page', $page);
        $known = $this->versions->findMany(array_map(static fn (Decision $decision): int => $decision->result_version_id, $paginator->items()));
        $rows = [];

        foreach ($paginator->items() as $decision) {
            $version = $known[$decision->result_version_id] ?? null;

            if ($version instanceof ResultVersionData) {
                $rows[] = $this->row($decision, $version);
            }
        }

        return new LengthAwarePaginator($rows, $paginator->total(), $perPage, $page);
    }

    private function row(Decision $decision, ResultVersionData $version): DecisionFeedRowData
    {
        return new DecisionFeedRowData(
            decisionId: $decision->id,
            resultVersionId: $version->id,
            eventId: $version->eventId,
            roundId: $version->roundId,
            versionNumber: $version->versionNumber,
            decision: $decision->decision,
            fromState: $decision->from_state,
            toState: $decision->to_state,
            reason: $decision->reason,
            decidedBy: $decision->decided_by,
            createdAt: $decision->created_at,
        );
    }
}
