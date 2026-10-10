<?php

declare(strict_types=1);

namespace App\Features\Health\Actions;

use App\Features\Health\DTOs\ReverbReadingData;
use App\Features\Health\DTOs\ReverbTargetData;
use App\Features\Health\Policies\HealthAccess;
use App\Features\Health\Support\HealthAuthorizer;
use App\Features\Health\Support\ReverbProbe;
use App\Features\Health\Support\ReverbReadings;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Support\Clock;

#[RequiresAbility(HealthAccess::VIEW_ABILITY)]
final readonly class RefreshReverbCheckAction
{
    public const int REUSE_SECONDS = 30;

    public function __construct(
        private HealthAuthorizer $authorizer,
        private ReverbTargetData $target,
        private ReverbProbe $probe,
        private ReverbReadings $readings,
        private Clock $clock,
    ) {}

    public function execute(ActorData $actor): ReverbReadingData
    {
        $this->authorizer->authorize($actor, 'view', HealthAccess::VIEW_ABILITY, 'check the Reverb connection');

        $now = $this->clock->now();
        $latest = $this->readings->latest();

        if ($latest instanceof ReverbReadingData && $now->getTimestamp() - $latest->checkedAt->getTimestamp() < self::REUSE_SECONDS) {
            return $latest;
        }

        $reading = new ReverbReadingData($this->probe->isReachable($this->target), $now);
        $this->readings->store($reading);

        return $reading;
    }
}
