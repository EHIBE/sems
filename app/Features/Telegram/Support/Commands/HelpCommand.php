<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\CommandRegistry;
use App\Features\Telegram\Support\TelegramText;

final readonly class HelpCommand implements BotCommand
{
    private const array MENU = ['standings' => 'Standings', 'medals' => 'Medals', 'results' => 'Results', 'schedule' => 'Today', 'live' => 'Live now', 'upcoming' => 'Up next'];

    public function __construct(private CommandRegistry $registry) {}

    public function name(): string
    {
        return 'help';
    }

    public function description(): string
    {
        return 'List the commands';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $lines = [TelegramText::bold('Commands')];

        foreach ($this->registry->all() as $command) {
            $lines[] = '/'.$command->name().' · '.TelegramText::escape($command->description());
        }

        $buttons = [];

        foreach (self::MENU as $command => $label) {
            $buttons[] = TelegramText::button($label, $command);
        }

        return TelegramText::reply($lines, TelegramText::rows($buttons, 3));
    }
}
