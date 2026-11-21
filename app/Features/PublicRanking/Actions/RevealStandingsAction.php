<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\SnapshotConflictException;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Models\StandingsCurtain;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotRepublisher;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(PublicRankingAccess::REVEAL_ABILITY)]
final readonly class RevealStandingsAction
{
    public const string REASON = 'standings_revealed';

    public const string SCHEDULED_REASON = 'scheduled reveal';

    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private StandingsCurtainQuery $curtains,
        private PublicSnapshotLocator $snapshots,
        private SnapshotRepublisher $republisher,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): bool
    {
        $this->authorizer->authorizeReveal($actor);

        $isScheduled = $actor->kind === ActorKind::System;
        $edition = $this->curtains->publicEdition();

        if (! $edition instanceof EditionData) {
            return $isScheduled ? false : throw CurtainNotAllowedException::noPublicEdition();
        }

        $now = $this->clock->now();

        try {
            return $this->database->transaction(fn (): bool => $this->reveal($actor, $edition, $isScheduled, $now));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id, $uniqueConstraintViolationException);
        }
    }

    private function reveal(ActorData $actor, EditionData $edition, bool $isScheduled, CarbonImmutable $now): bool
    {
        $this->snapshots->lockedNewestVersion($edition->id);
        $row = $this->curtains->lockedForEdition($edition->id);

        if (! $row instanceof StandingsCurtain) {
            return $isScheduled ? false : throw CurtainNotAllowedException::alreadyShown($edition->id);
        }

        $curtain = $this->curtains->data($row);

        if ($isScheduled && ! $curtain->isRevealDue($now)) {
            return false;
        }

        $row->delete();
        $snapshot = $this->republisher->republish($actor, $edition, self::REASON, $now);

        $this->audit->execute(new AuditEntryData(
            action: AuditAction::StandingsRevealed,
            actor: $actor,
            subject: AuditSubject::StandingsCurtain,
            subjectId: $row->id,
            editionId: $edition->id,
            before: $curtain->auditValues(),
            after: ['version' => $snapshot?->version],
            reason: $isScheduled ? self::SCHEDULED_REASON : null,
        ));

        return true;
    }
}
