<?php

declare(strict_types=1);

namespace App\Features\Telegram\Contracts;

use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;

interface BotCommand
{
    public function name(): string;

    public function description(): string;

    public function handle(BotRequest $request): TelegramReply;
}
