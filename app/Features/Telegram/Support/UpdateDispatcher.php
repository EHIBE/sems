<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramUpdate;
use Illuminate\Contracts\Config\Repository;

final readonly class UpdateDispatcher
{
    public const string UNKNOWN = 'Unknown command. Send /help to see what I can do.';

    public function __construct(
        private CommandRegistry $registry,
        private TelegramClient $client,
        private ChatThrottle $throttle,
        private Repository $config,
    ) {}

    public function dispatch(TelegramUpdate $update): void
    {
        $username = $this->config->get('services.telegram.username');
        $request = BotRequest::fromUpdate($update, is_string($username) ? ltrim($username, '@') : '');

        if ($request instanceof BotRequest && $this->throttle->allowsCommand($request->chatId)) {
            $command = $this->registry->find($request->command);
            $reply = $command instanceof BotCommand ? $command->handle($request) : TelegramText::reply([self::UNKNOWN]);

            $this->throttle->holdSend($request->chatId);
            $this->client->send($request->chatId, $reply);
        }

        if ($update->callbackQueryId !== null) {
            $this->client->answerCallback($update->callbackQueryId);
        }
    }
}
