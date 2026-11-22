<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\DTOs\CurtainData;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\InvalidCurtainException;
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
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(PublicRankingAccess::CURTAIN_ABILITY)]
final readonly class HideStandingsAction
{
    public const string HIDDEN_REASON = 'standings_hidden';

    public const string UPDATED_REASON = 'standings_curtain_updated';

    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private StandingsCurtainQuery $curtains,
        private PublicSnapshotLocator $snapshots,
        private SnapshotRepublisher $republisher,
        private AuditRecorder $audit,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, CurtainData $curtain): bool
    {
        $this->authorizer->authorizeCurtain($actor);

        $now = $this->clock->now();
        $this->validate($curtain, $now);

        $edition = $this->curtains->publicEdition();

        if (! $edition instanceof EditionData) {
            throw CurtainNotAllowedException::noPublicEdition();
        }

        try {
            return $this->database->transaction(fn (): bool => $this->hide($actor, $edition, $curtain, $now));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id, $uniqueConstraintViolationException);
        }
    }

    private function hide(ActorData $actor, EditionData $edition, CurtainData $curtain, CarbonImmutable $now): bool
    {
        $this->snapshots->lockedNewestVersion($edition->id);
        $existing = $this->curtains->lockedForEdition($edition->id);
        $before = $existing instanceof StandingsCurtain ? $this->curtains->data($existing) : null;

        if ($before instanceof CurtainData && $before->sameAs($curtain)) {
            return false;
        }

        $row = StandingsCurtain::query()->updateOrCreate(['edition_id' => $edition->id], [
            'mode' => $curtain->mode,
            'headline' => $curtain->headline,
            'message' => $curtain->message,
            'reveal_at' => $curtain->revealAt,
        ]);

        $snapshot = $this->republisher->republish($actor, $edition, $before instanceof CurtainData ? self::UPDATED_REASON : self::HIDDEN_REASON, $now, true);

        $this->audit->execute(new AuditEntryData(
            action: $before instanceof CurtainData ? AuditAction::StandingsCurtainUpdated : AuditAction::StandingsHidden,
            actor: $actor,
            subject: AuditSubject::StandingsCurtain,
            subjectId: $row->id,
            editionId: $edition->id,
            before: $before?->auditValues(),
            after: [...$curtain->auditValues(), 'version' => $snapshot?->version],
        ));

        return true;
    }

    private function validate(CurtainData $curtain, CarbonImmutable $now): void
    {
        $headlineLength = mb_strlen($curtain->headline);

        if ($curtain->headline !== trim($curtain->headline)
            || $headlineLength < CurtainData::HEADLINE_MIN_LENGTH
            || $headlineLength > CurtainData::HEADLINE_MAX_LENGTH
            || preg_match('/\p{Cc}/u', $curtain->headline) !== 0) {
            throw InvalidCurtainException::headline();
        }

        if ($curtain->message !== null
            && (mb_strlen($curtain->message) > CurtainData::MESSAGE_MAX_LENGTH || preg_match('/[^\P{Cc}\n]/u', $curtain->message) !== 0)) {
            throw InvalidCurtainException::message();
        }

        if ($curtain->revealAt instanceof CarbonImmutable && ! $curtain->revealAt->greaterThan($now)) {
            throw InvalidCurtainException::revealTime();
        }
    }
}
