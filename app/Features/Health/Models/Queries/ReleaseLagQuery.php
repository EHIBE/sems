<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Features\Submissions\Contracts\ReleasableResults;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;

final readonly class ReleaseLagQuery
{
    public const string NAME = 'Release lag';

    public function __construct(
        private CurrentEdition $editions,
        private ReleasableResults $releasable,
        private SettingsReader $settings,
        private Clock $clock,
        private DisplayTime $display,
    ) {}

    public function card(): HealthCardData
    {
        $edition = $this->editions->activeReal();

        if (! $edition instanceof EditionData) {
            return new HealthCardData(self::NAME, 'No active edition', HealthStatus::Ok, 'Nothing is released while no real edition is active.', 'nothing is released while no real edition is active.');
        }

        $now = $this->clock->now();
        $dueSince = $this->releasable->oldestDueSince($edition->id, $now);
        $thresholdMinutes = $this->settings->integer(SettingKey::HealthReleaseLagMinutes);

        if (! $dueSince instanceof CarbonImmutable) {
            return new HealthCardData(self::NAME, 'On time', HealthStatus::Ok, "No approved result is waiting for release. Alert after {$thresholdMinutes} minutes of lag.", 'no approved result is waiting for release.');
        }

        $lagSeconds = max(0, $now->getTimestamp() - $dueSince->getTimestamp());
        $lagMinutes = intdiv($lagSeconds, 60);

        return new HealthCardData(
            self::NAME,
            $lagMinutes === 0 ? 'Releasing now' : "{$lagMinutes} min late",
            $lagSeconds > $thresholdMinutes * 60 ? HealthStatus::Critical : HealthStatus::Ok,
            'The oldest waiting release was due '.$this->display->format($dueSince).". Alert after {$thresholdMinutes} minutes of lag.",
            $lagMinutes === 0 ? 'a due release is going out now.' : "the oldest waiting release is {$lagMinutes} min late.",
        );
    }
}
