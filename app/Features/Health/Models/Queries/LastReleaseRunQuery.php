<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Support\DisplayTime;
use App\Features\Health\Support\HealthCacheKeys;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository;

final readonly class LastReleaseRunQuery
{
    public const string NAME = 'Last release run';

    public function __construct(
        private CurrentEdition $editions,
        private Repository $cache,
        private Clock $clock,
        private DisplayTime $display,
    ) {}

    public function card(): HealthCardData
    {
        $edition = $this->editions->activeReal();

        if (! $edition instanceof EditionData) {
            return new HealthCardData(self::NAME, 'No active edition', HealthStatus::Ok, 'No release runs while no real edition is active.', 'no release runs while no real edition is active.');
        }

        $now = $this->clock->now();
        $released = $this->moment(HealthCacheKeys::releaseCompleted($edition->id));
        $recomputed = $this->moment(HealthCacheKeys::standingsRecomputed($edition->id));

        return new HealthCardData(
            self::NAME,
            $released instanceof CarbonImmutable ? $this->display->ago($released, $now) : 'None yet',
            HealthStatus::Ok,
            $this->detail($released, $recomputed),
            $released instanceof CarbonImmutable ? 'the last release finished '.$this->display->ago($released, $now).'.' : 'no release has completed yet.',
        );
    }

    private function detail(?CarbonImmutable $released, ?CarbonImmutable $recomputed): string
    {
        $release = $released instanceof CarbonImmutable
            ? 'The public board was last released '.$this->display->format($released).'.'
            : 'No release has completed since this card started recording.';

        $standings = $recomputed instanceof CarbonImmutable
            ? 'Standings were last recomputed '.$this->display->format($recomputed).'.'
            : 'No standings recompute has been recorded.';

        return "{$release} {$standings}";
    }

    private function moment(string $key): ?CarbonImmutable
    {
        $stored = $this->cache->get($key);

        return is_int($stored) ? CarbonImmutable::createFromTimestampUTC($stored) : null;
    }
}
