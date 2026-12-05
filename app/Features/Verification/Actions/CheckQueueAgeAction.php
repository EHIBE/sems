<?php

declare(strict_types=1);

namespace App\Features\Verification\Actions;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\ReviewQueueFilterData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Events\QueueAgeExceeded;
use App\Features\Verification\Policies\VerificationAbilities;
use App\Features\Verification\Support\QueueAge;
use App\Features\Verification\Support\VerificationAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

#[RequiresAbility(VerificationAbilities::CHECK_QUEUE_AGE)]
final readonly class CheckQueueAgeAction
{
    public const int REPEAT_SECONDS = 1800;

    public function __construct(
        private VerificationAuthorizer $authorizer,
        private CurrentEdition $editions,
        private EventCatalog $events,
        private ResultVersions $versions,
        private SettingsReader $settings,
        private Clock $clock,
        private Repository $cache,
        private Dispatcher $dispatcher,
    ) {}

    public function execute(ActorData $actor): int
    {
        $this->authorizer->authorizeSystem($actor, 'checkQueueAge', VerificationAbilities::CHECK_QUEUE_AGE);

        $raised = 0;

        foreach ($this->editions->all() as $edition) {
            if ($edition->status === EditionStatus::Active && $this->alert($edition)) {
                $raised++;
            }
        }

        return $raised;
    }

    private function alert(EditionData $edition): bool
    {
        $oldest = $this->oldestWaiting($edition);

        if (! $oldest instanceof ResultVersionData || ! $oldest->submittedAt instanceof CarbonImmutable) {
            return false;
        }

        $thresholdMinutes = $this->settings->integer(SettingKey::VerificationSlaMinutes, $edition->id);
        $ageSeconds = QueueAge::secondsBetween($oldest->submittedAt, $this->clock->now());

        if (! QueueAge::isOverdue($ageSeconds, $thresholdMinutes) || ! $this->cache->add($this->key($oldest->id), true, self::REPEAT_SECONDS)) {
            return false;
        }

        $this->dispatcher->dispatch(new QueueAgeExceeded(
            editionId: $edition->id,
            oldestVersionId: $oldest->id,
            ageMinutes: intdiv($ageSeconds, 60),
            thresholdMinutes: $thresholdMinutes,
        ));

        return true;
    }

    private function oldestWaiting(EditionData $edition): ?ResultVersionData
    {
        $eventIds = array_map(static fn (EventData $event): int => $event->id, $this->events->forEdition($edition->id));

        if ($eventIds === []) {
            return null;
        }

        $queue = $this->versions->queue(new ReviewQueueFilterData([VersionState::Submitted, VersionState::UnderReview], $eventIds), 1);

        return $queue[0] ?? null;
    }

    private function key(int $versionId): string
    {
        return "verification:queue-age:{$versionId}";
    }
}
