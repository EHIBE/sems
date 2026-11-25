<?php

declare(strict_types=1);

namespace App\Features\Telegram\Console;

use App\Features\Telegram\DTOs\TelegramUpdate;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use App\Features\Telegram\Support\TelegramClient;
use App\Features\Telegram\Support\UpdateDispatcher;
use Illuminate\Console\Command;
use Illuminate\Contracts\Cache\Repository as Cache;

final class PollTelegramUpdatesCommand extends Command
{
    public const string OFFSET_KEY = 'telegram-poll-offset';

    private const int MAX_BATCHES = 10;

    protected $signature = 'sems:telegram:poll';

    protected $description = 'Read waiting Telegram updates once and answer them (local machines without a webhook)';

    public function handle(TelegramClient $client, UpdateDispatcher $dispatcher, Cache $cache): int
    {
        if (! $this->laravel->environment('local', 'testing')) {
            $this->error('Polling runs on local machines only. Production uses the webhook.');

            return self::FAILURE;
        }

        $handled = 0;

        try {
            for ($batch = 0; $batch < self::MAX_BATCHES; $batch++) {
                $offset = $cache->get(self::OFFSET_KEY);
                $updates = $client->call('getUpdates', ['offset' => is_int($offset) ? $offset : 0, 'timeout' => 0, 'allowed_updates' => ['message', 'callback_query']]);

                if (! is_array($updates) || $updates === []) {
                    break;
                }

                foreach ($updates as $payload) {
                    $handled += $this->handleOne(is_array($payload) ? $payload : [], $dispatcher, $cache);
                }
            }
        } catch (TelegramApiException|TelegramRateLimitedException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Handled {$handled} updates.");

        return self::SUCCESS;
    }

    /**
     * @param  array<mixed>  $payload
     */
    private function handleOne(array $payload, UpdateDispatcher $dispatcher, Cache $cache): int
    {
        $updateId = $payload['update_id'] ?? null;

        if (! is_int($updateId)) {
            return 0;
        }

        $update = TelegramUpdate::fromPayload($payload);

        if ($update instanceof TelegramUpdate) {
            $dispatcher->dispatch($update);
        }

        $cache->forever(self::OFFSET_KEY, $updateId + 1);

        return $update instanceof TelegramUpdate ? 1 : 0;
    }
}
