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

final readonly class UpcomingCommand implements BotCommand
{
    public const int LIMIT = 10;

    public function __construct(
        private PublicSchedule $schedule,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'upcoming';
    }

    public function description(): string
    {
        return 'The next sessions';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $schedule = $this->schedule->forPublicEdition();

        if (! $schedule instanceof PublicScheduleData) {
            return TelegramText::reply([ScheduleCommand::NO_SCHEDULE]);
        }

        $now = $this->formatter->now();
        $next = array_slice(array_values(array_filter($schedule->sessions, static fn (PublicSessionData $session): bool => $session->startsAt->greaterThan($now))), 0, self::LIMIT);

        if ($next === []) {
            return TelegramText::reply(['No more sessions scheduled.']);
        }

        $lines = [TelegramText::bold('Up next')];
        $day = '';

        foreach ($next as $session) {
            $sessionDay = $this->formatter->day($session->startsAt);

            if ($sessionDay !== $day) {
                $lines[] = '<i>'.TelegramText::escape($sessionDay).'</i>';
                $day = $sessionDay;
            }

            $lines[] = $this->formatter->session($session);
        }

        return TelegramText::reply($lines);
    }
}
