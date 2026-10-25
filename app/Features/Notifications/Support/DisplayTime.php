<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class DisplayTime
{
    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private Clock $clock,
        private Repository $config,
    ) {}

    public function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }

    public function now(): CarbonImmutable
    {
        return $this->in($this->clock->now());
    }

    public function in(CarbonImmutable $moment): CarbonImmutable
    {
        return $moment->setTimezone($this->timezone());
    }

    public function format(CarbonImmutable $moment, string $pattern): string
    {
        return $this->in($moment)->format($pattern);
    }

    public function clockTime(CarbonImmutable $moment, CarbonImmutable $reference): string
    {
        $local = $this->in($moment);

        if ($local->isSameDay($this->in($reference))) {
            return $local->format('H:i');
        }

        return $local->format('j M, H:i');
    }
}
