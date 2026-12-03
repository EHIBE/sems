<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Actions;

use App\Features\Editions\DTOs\EditionData;
use App\Features\PublicRanking\Exceptions\CurtainNotAllowedException;
use App\Features\PublicRanking\Exceptions\SnapshotConflictException;
use App\Features\PublicRanking\Models\Queries\PublicSnapshotLocator;
use App\Features\PublicRanking\Models\Queries\StandingsCurtainQuery;
use App\Features\PublicRanking\Policies\PublicRankingAccess;
use App\Features\PublicRanking\Support\PublicRankingAuthorizer;
use App\Features\PublicRanking\Support\SnapshotRepublisher;
use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Support\Clock;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\UniqueConstraintViolationException;

#[RequiresAbility(PublicRankingAccess::CURTAIN_ABILITY)]
final readonly class SaveCategoryFilterAction
{
    public const string REASON = 'category_filter_changed';

    public function __construct(
        private PublicRankingAuthorizer $authorizer,
        private StandingsCurtainQuery $curtains,
        private PublicSnapshotLocator $snapshots,
        private UpdateSettingAction $settings,
        private SnapshotRepublisher $republisher,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor, bool $isShown): bool
    {
        $this->authorizer->authorizeCategoryFilter($actor);

        $edition = $this->curtains->publicEdition() ?? throw CurtainNotAllowedException::noPublicEdition();

        try {
            return $this->database->transaction(fn (): bool => $this->save($actor, $edition, $isShown));
        } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
            throw SnapshotConflictException::releasedMeanwhile($edition->id, $uniqueConstraintViolationException);
        }
    }

    private function save(ActorData $actor, EditionData $edition, bool $isShown): bool
    {
        $this->snapshots->lockedNewestVersion($edition->id);

        if (! $this->settings->execute(new UpdateSettingData(SettingKey::PublicCategoryFilter, $isShown, $edition->id), $actor)->changed) {
            return false;
        }

        $this->republisher->republish($actor, $edition, self::REASON, $this->clock->now());

        return true;
    }
}
