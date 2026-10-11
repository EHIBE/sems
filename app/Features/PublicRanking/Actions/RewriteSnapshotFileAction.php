<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotDelivery;
use App\Features\PublicRanking\Support\SnapshotFile;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(PublicRankingAccess::RELEASE_ABILITY)]
final readonly class RewriteSnapshotFileAction
{
    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private PublicSnapshotLocator $snapshots,
        private SnapshotFile $file,
        private SnapshotDelivery $delivery,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): ReleaseResultData
    {
        $this->authorizer->authorizeRelease($actor);

        $latest = $this->snapshots->latest();

        if (! $latest instanceof PublishedSnapshotData) {
            return $this->withdraw($actor);
        }

        if ($this->isCurrent($latest)) {
            return ReleaseResultData::idle();
        }

        $this->database->transaction(function () use ($actor, $latest): void {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::ReleaseRun,
                actor: $actor,
                subject: AuditSubject::Release,
                editionId: $latest->editionId,
                after: ['version' => $latest->version, 'versions_released' => 0],
                reason: 'snapshot_file_rewritten',
            ));

            $this->delivery->deliver($latest, 0, $this->clock->now());
        });

        return new ReleaseResultData(ReleaseOutcome::Rewritten, $latest->editionId, $latest->version, 0);
    }

    private function withdraw(ActorData $actor): ReleaseResultData
    {
        if (! $this->file->exists()) {
            return ReleaseResultData::idle();
        }

        $this->database->transaction(function () use ($actor): void {
            $this->audit->execute(new AuditEntryData(
                action: AuditAction::ReleaseRun,
                actor: $actor,
                subject: AuditSubject::Release,
                before: ['edition_id' => $this->file->currentEditionId(), 'version' => $this->file->currentVersion()],
                reason: 'snapshot_file_removed',
            ));

            $this->file->remove();
        });

        return new ReleaseResultData(ReleaseOutcome::Cleared, null, null, 0);
    }

    private function isCurrent(PublishedSnapshotData $snapshot): bool
    {
        $generatedAt = $snapshot->payload['generated_at'] ?? null;

        return is_string($generatedAt) && $this->file->matches($snapshot->editionId, $snapshot->version, $generatedAt);
    }
}
