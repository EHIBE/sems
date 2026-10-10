<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\SnapshotDocument;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Features\PublicRanking\Support\SnapshotJson;

final readonly class ServeBoardSnapshotAction
{
    public function __construct(
        private SnapshotFile $file,
        private SnapshotJson $json,
        private PublicSnapshotLocator $snapshots,
    ) {}

    public function execute(): ?SnapshotDocument
    {
        return $this->fromFile() ?? $this->fromDatabase();
    }

    private function fromFile(): ?SnapshotDocument
    {
        $contents = $this->file->contents();

        if ($contents === null) {
            return null;
        }

        $version = $this->json->decode($contents)['version'] ?? null;

        return is_int($version) ? new SnapshotDocument($version, $contents) : null;
    }

    private function fromDatabase(): ?SnapshotDocument
    {
        $latest = $this->snapshots->latest();

        return $latest instanceof PublishedSnapshotData
            ? new SnapshotDocument($latest->version, $this->json->encode($latest->payload))
            : null;
    }
}
