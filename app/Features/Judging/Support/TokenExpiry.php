<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\SessionData;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Config\Repository;

final readonly class TokenExpiry
{
    public const int GRACE_HOURS = 6;

    private const string FALLBACK_TIMEZONE = 'Asia/Manila';

    public function __construct(
        private EventCatalog $events,
        private Repository $config,
        private Clock $clock,
    ) {}

    public function forEvent(int $eventId): CarbonImmutable
    {
        $timezone = $this->timezone();
        $last = $this->lastSession($this->events->sessions($eventId));

        $base = match (true) {
            $last instanceof SessionData && $last->endsAt instanceof CarbonImmutable => $last->endsAt,
            $last instanceof SessionData => $last->startsAt->setTimezone($timezone)->setTime(23, 59, 59),
            default => $this->clock->now()->setTimezone($timezone)->setTime(23, 59, 59),
        };

        return $base->utc()->addHours(self::GRACE_HOURS);
    }

    /**
     * @param  array<int, SessionData>  $sessions
     */
    private function lastSession(array $sessions): ?SessionData
    {
        $last = null;

        foreach ($sessions as $session) {
            if (! $last instanceof SessionData || [$session->startsAt->getTimestamp(), $session->id] > [$last->startsAt->getTimestamp(), $last->id]) {
                $last = $session;
            }
        }

        return $last;
    }

    private function timezone(): string
    {
        $timezone = $this->config->get('sems.display_timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : self::FALLBACK_TIMEZONE;
    }
}
