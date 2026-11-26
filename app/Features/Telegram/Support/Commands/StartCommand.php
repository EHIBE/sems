<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;

final readonly class StartCommand implements BotCommand
{
    public const string WELCOME = "<b>Welcome to the SEMS bot.</b>\nAsk for the standings, the medals, released results and the schedule. Staff groups linked by an admin also get result alerts.";

    public function __construct(private HelpCommand $help) {}

    public function name(): string
    {
        return 'start';
    }

    public function description(): string
    {
        return 'What this bot does';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $help = $this->help->handle($request);

        return new TelegramReply(self::WELCOME."\n\n".$help->text, $help->keyboard);
    }
}
