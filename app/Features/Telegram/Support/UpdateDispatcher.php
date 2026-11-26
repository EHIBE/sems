<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\Contracts\StaffCommand;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramUpdate;
use Illuminate\Contracts\Config\Repository;

final readonly class UpdateDispatcher
{
    public const string UNKNOWN = 'Unknown command. Send /help to see what I can do.';

    public const string NOT_AUTHORIZED = 'You are not allowed to run this command.';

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
            $reply = match (true) {
                ! $command instanceof BotCommand => TelegramText::reply([self::UNKNOWN]),
                $command instanceof StaffCommand && ! $this->isAuthorized($request->username) => TelegramText::reply([self::NOT_AUTHORIZED]),
                default => $command->handle($request),
            };

            $this->throttle->holdSend($request->chatId);
            $this->client->send($request->chatId, $reply);
        }

        if ($update->callbackQueryId !== null) {
            $this->client->answerCallback($update->callbackQueryId);
        }
    }

    /**
     * Telegram usernames are case-insensitive, and the list may name them with or without the @.
     */
    private function isAuthorized(?string $username): bool
    {
        $configured = $this->config->get('services.telegram.authorized_users');

        if ($username === null || ! is_string($configured)) {
            return false;
        }

        $normalize = static fn (string $name): string => strtolower(ltrim(trim($name), '@'));

        return in_array($normalize($username), array_filter(array_map($normalize, explode(',', $configured)), static fn (string $name): bool => $name !== ''), true);
    }
}
