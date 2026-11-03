<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Models\PublishedSnapshot;

final readonly class PublicSnapshotLocator
{
    public function __construct(private CurrentEdition $editions) {}

    public function latest(): ?PublishedSnapshotData
    {
        foreach ($this->candidates() as $editionId) {
            $snapshot = $this->newest($editionId);

            if ($snapshot instanceof PublishedSnapshotData) {
                return $snapshot;
            }
        }

        return null;
    }

    public function newest(int $editionId): ?PublishedSnapshotData
    {
        $snapshot = PublishedSnapshot::query()
            ->where('edition_id', $editionId)
            ->orderByDesc('version')
            ->first();

        return $snapshot instanceof PublishedSnapshot ? $this->data($snapshot) : null;
    }

    public function lockedNewestVersion(int $editionId): int
    {
        $maximum = PublishedSnapshot::query()->where('edition_id', $editionId)->lockForUpdate()->max('version');

        return is_numeric($maximum) ? (int) $maximum : 0;
    }

    /**
     * @return list<int>
     */
    private function candidates(): array
    {
        $closed = [];

        foreach ($this->editions->all() as $edition) {
            if ($edition->isRehearsal()) {
                continue;
            }

            if ($edition->status === EditionStatus::Active) {
                return [$edition->id];
            }

            if ($edition->status === EditionStatus::Closed) {
                $closed[] = $edition->id;
            }
        }

        return $closed;
    }

    private function data(PublishedSnapshot $snapshot): PublishedSnapshotData
    {
        $payload = [];

        foreach ($snapshot->payload as $key => $value) {
            $payload[(string) $key] = $value;
        }

        $edition = is_array($payload['edition'] ?? null) ? $payload['edition'] : [];
        unset($edition['id']);
        $payload['edition'] = ['id' => $snapshot->edition_id, ...$edition];

        return new PublishedSnapshotData($snapshot->edition_id, $snapshot->version, $payload);
    }
}
