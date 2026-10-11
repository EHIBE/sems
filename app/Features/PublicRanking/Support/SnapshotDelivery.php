<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Support;

use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Events\Dispatcher;

final readonly class SnapshotDelivery
{
    public function __construct(
        private SnapshotFile $file,
        private SnapshotJson $json,
        private Dispatcher $dispatcher,
    ) {}

    public function deliver(PublishedSnapshotData $snapshot, int $versionsReleased, CarbonImmutable $releasedAt): void
    {
        $this->file->write($snapshot->version, $this->json->encode($snapshot->payload));

        if ($versionsReleased < 1) {
            return;
        }

        $this->dispatcher->dispatch(new ReleaseCompleted(
            editionId: $snapshot->editionId,
            version: $snapshot->version,
            versionsReleased: $versionsReleased,
            releasedAt: $releasedAt,
        ));
    }
}
