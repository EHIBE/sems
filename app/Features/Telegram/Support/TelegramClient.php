<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Response;

final readonly class TelegramClient
{
    public const string API_HOST = 'https://api.telegram.org';

    private const int CONNECT_TIMEOUT_SECONDS = 3;

    private const int TIMEOUT_SECONDS = 10;

    public function __construct(
        private Factory $http,
        private Repository $config,
    ) {}

    public function isConfigured(): bool
    {
        return $this->token() !== '';
    }

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function call(string $method, array $parameters = []): mixed
    {
        $token = $this->token();

        if ($token === '') {
            throw TelegramApiException::notConfigured();
        }

        try {
            $response = $this->http
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->timeout(self::TIMEOUT_SECONDS)
                ->withoutRedirecting()
                ->acceptJson()
                ->asJson()
                ->post(self::API_HOST.'/bot'.$token.'/'.$method, $parameters);
        } catch (ConnectionException) {
            throw TelegramApiException::unreachable($method);
        }

        return $this->result($method, $response);
    }

    public function send(int $chatId, TelegramReply $reply): void
    {
        $this->call('sendMessage', ['chat_id' => $chatId, ...$reply->toParameters()]);
    }

    public function answerCallback(string $callbackQueryId): void
    {
        $this->call('answerCallbackQuery', ['callback_query_id' => $callbackQueryId]);
    }

    private function result(string $method, Response $response): mixed
    {
        $body = $response->json();
        $body = is_array($body) ? $body : [];

        if ($response->successful() && ($body['ok'] ?? false) === true) {
            return $body['result'] ?? null;
        }

        $parameters = is_array($body['parameters'] ?? null) ? $body['parameters'] : [];
        $retryAfter = $parameters['retry_after'] ?? null;
        $movedTo = $parameters['migrate_to_chat_id'] ?? null;

        if ($response->status() === 429) {
            throw new TelegramRateLimitedException(is_int($retryAfter) && $retryAfter > 0 ? $retryAfter : 1);
        }

        if (is_int($movedTo)) {
            throw TelegramApiException::chatMoved($movedTo);
        }

        $description = $body['description'] ?? null;

        throw TelegramApiException::refused($method, $response->status(), is_string($description) ? $description : 'no description');
    }

    private function token(): string
    {
        $token = $this->config->get('services.telegram.token');

        return is_string($token) ? $token : '';
    }
}
