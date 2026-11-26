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

final readonly class ScheduleCommand implements BotCommand
{
    public const string NO_SCHEDULE = 'No schedule yet.';

    public function __construct(
        private PublicSchedule $schedule,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'schedule';
    }

    public function description(): string
    {
        return 'Sessions of a day: /schedule tomorrow or /schedule 2026-12-14';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $day = $this->day($request->argument);

        if (! $day instanceof CarbonImmutable) {
            return TelegramText::reply(['Use /schedule, /schedule today, /schedule tomorrow or /schedule 2026-12-14.']);
        }

        $schedule = $this->schedule->forPublicEdition();

        if (! $schedule instanceof PublicScheduleData) {
            return TelegramText::reply([self::NO_SCHEDULE]);
        }

        $date = $day->format('Y-m-d');
        $sessions = array_filter($schedule->sessions, fn (PublicSessionData $session): bool => $this->formatter->localDate($session->startsAt) === $date);
        $title = TelegramText::bold('Schedule').' · '.TelegramText::escape($this->formatter->day($day));
        $lines = $sessions === []
            ? [$title, 'No sessions on this day.']
            : [$title, ...array_values(array_map($this->formatter->session(...), $sessions))];

        return TelegramText::reply($lines, [[
            TelegramText::button('Previous day', $this->name(), $day->subDay()->format('Y-m-d')),
            TelegramText::button('Next day', $this->name(), $day->addDay()->format('Y-m-d')),
        ]]);
    }

    private function day(string $argument): ?CarbonImmutable
    {
        $today = $this->formatter->now()->startOfDay();

        return match (mb_strtolower($argument)) {
            '', 'today' => $today,
            'tomorrow' => $today->addDay(),
            default => $this->formatter->parseLocalDate($argument),
        };
    }
}
