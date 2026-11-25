<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Telegram\Contracts\StaffCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\StaffGroups;
use App\Features\Telegram\Support\TelegramText;

final readonly class LinkCommand implements StaffCommand
{
    public function __construct(private StaffGroups $groups) {}

    public function name(): string
    {
        return 'link';
    }

    public function description(): string
    {
        return 'Show this chat id to set up staff alerts';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $roles = $this->groups->rolesOf($request->chatId);
        $lines = ['This chat id is <code>'.$request->chatId.'</code> ('.$request->chatKind->value.' chat).'];

        if ($roles === []) {
            $lines[] = "It gets no staff alerts. To send a role's alerts here, an admin puts this id in System settings, Telegram groups.";

            return TelegramText::reply($lines);
        }

        $lines[] = 'It gets the staff alerts of: '.TelegramText::escape(implode(', ', array_map(ucfirst(...), $roles))).'.';

        return TelegramText::reply($lines);
    }
}
