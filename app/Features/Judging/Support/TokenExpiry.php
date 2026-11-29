<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class TokenExpiry
{
    public const int GRACE_HOURS = 6;

    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private EventCatalog $events,
        private RoundCatalog $rounds,
        private Repository $config,
        private Clock $clock,
    ) {}

    public function forEvent(int $eventId): CarbonImmutable
    {
        $timezone = $this->timezone();
        $slots = [];

        foreach ($this->events->sessions($eventId) as $session) {
            $slots[] = [$session->startsAt, $session->endsAt];
        }

        foreach ($this->rounds->forEvent($eventId) as $round) {
            if ($round->startsAt instanceof CarbonImmutable) {
                $slots[] = [$round->startsAt, $round->endsAt];
            }
        }

        $base = null;

        foreach ($slots as [$startsAt, $endsAt]) {
            $end = $endsAt ?? $startsAt->setTimezone($timezone)->setTime(23, 59, 59);
            $base = $base instanceof CarbonImmutable && $base->greaterThanOrEqualTo($end) ? $base : $end;
        }

        $base ??= $this->clock->now()->setTimezone($timezone)->setTime(23, 59, 59);

        return $base->utc()->addHours(self::GRACE_HOURS);
    }

    private function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }
}
