<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\ResultVersion;

final readonly class ScopeStatus
{
    /**
     * @return list<ResultVersion> Versions of the scope that keep it taken, newest first, locked for the transaction
     */
    public function blocking(int $eventId, ?int $roundId): array
    {
        $versions = ResultVersion::inScope($eventId, $roundId)
            ->whereIn('state', array_map(static fn (VersionState $state): string => $state->value, $this->blockingStates()))
            ->orderByDesc('version_number')
            ->lockForUpdate()
            ->get(['id', 'event_id', 'round_id', 'version_number', 'state']);

        return array_values($versions->all());
    }

    public function current(int $eventId, ?int $roundId): ?ResultVersion
    {
        return ResultVersion::inScope($eventId, $roundId)
            ->orderByDesc('version_number')
            ->first(['id', 'event_id', 'round_id', 'version_number', 'state']);
    }

    /**
     * @return list<VersionState>
     */
    public function blockingStates(): array
    {
        return [
            VersionState::Submitted,
            VersionState::UnderReview,
            VersionState::Approved,
            VersionState::Locked,
            VersionState::Reopened,
        ];
    }
}
