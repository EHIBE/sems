<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\TelegramText;
use Carbon\CarbonImmutable;

final readonly class LiveCommand implements BotCommand
{
    public function __construct(
        private PublicSchedule $schedule,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'live';
    }

    public function description(): string
    {
        return 'Sessions playing now';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $schedule = $this->schedule->forPublicEdition();

        if (! $schedule instanceof PublicScheduleData) {
            return TelegramText::reply([ScheduleCommand::NO_SCHEDULE]);
        }

        $now = $this->formatter->now();
        $live = array_filter($schedule->sessions, fn (PublicSessionData $session): bool => $this->isLive($session, $now));

        if ($live === []) {
            return TelegramText::reply(['Nothing is being played right now.'], [[TelegramText::button('Up next', 'upcoming')]]);
        }

        return TelegramText::reply([TelegramText::bold('Playing now'), ...array_values(array_map($this->formatter->session(...), $live))]);
    }

    private function isLive(PublicSessionData $session, CarbonImmutable $now): bool
    {
        if ($session->startsAt->greaterThan($now)) {
            return false;
        }

        if ($session->endsAt instanceof CarbonImmutable) {
            return $session->endsAt->greaterThan($now);
        }

        return $this->formatter->localDate($session->startsAt) === $this->formatter->localDate($now);
    }
}
