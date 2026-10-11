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
        $latest = $this->snapshots->latest();

        if (! $latest instanceof PublishedSnapshotData) {
            return null;
        }

        return $this->fromFile($latest->editionId) ?? $this->fromDatabase($latest);
    }

    private function fromFile(int $editionId): ?SnapshotDocument
    {
        $contents = $this->file->contents();

        if ($contents === null) {
            return null;
        }

        $document = $this->json->decode($contents);

        if ($document === null || $this->json->editionId($document) !== $editionId) {
            return null;
        }

        $version = $document['version'] ?? null;

        return is_int($version) ? new SnapshotDocument($version, $contents) : null;
    }

    private function fromDatabase(PublishedSnapshotData $latest): SnapshotDocument
    {
        return new SnapshotDocument($latest->version, $this->json->encode($latest->payload));
    }
}
