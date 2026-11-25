<?php

declare(strict_types=1);

namespace App\Features\Telegram\Console;

use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Support\TelegramClient;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Routing\UrlGenerator;

final class SetTelegramWebhookCommand extends Command
{
    protected $signature = 'sems:telegram:webhook {--delete : Remove the webhook so sems:telegram:poll can read updates}';

    protected $description = 'Point the Telegram bot at this host, or remove the webhook';

    public function handle(TelegramClient $client, Repository $config, UrlGenerator $urls): int
    {
        try {
            if ($this->option('delete') === true) {
                $client->call('deleteWebhook');
                $this->info('Webhook removed.');

                return self::SUCCESS;
            }

            $secret = $config->get('services.telegram.webhook_secret');
            $url = $urls->route('api.telegram.webhook');

            if (! is_string($secret) || preg_match('/\A[A-Za-z0-9_-]{16,256}\z/', $secret) !== 1 || ! str_starts_with($url, 'https://')) {
                $this->error('Set TELEGRAM_WEBHOOK_SECRET (16 to 256 letters, digits, _ or -) and an https APP_URL first.');

                return self::FAILURE;
            }

            $me = $client->call('getMe');
            $actual = is_array($me) && is_string($me['username'] ?? null) ? $me['username'] : '';
            $configured = $config->get('services.telegram.username');

            if ($actual === '' || ! is_string($configured) || strcasecmp(ltrim($configured, '@'), $actual) !== 0) {
                $this->error("Set TELEGRAM_BOT_USERNAME={$actual} (the bot's username from BotFather), or group commands are ignored.");

                return self::FAILURE;
            }

            $client->call('setWebhook', ['url' => $url, 'secret_token' => $secret, 'allowed_updates' => ['message', 'callback_query']]);
        } catch (TelegramApiException $telegramApiException) {
            $this->error($telegramApiException->getMessage());

            return self::FAILURE;
        }

        $this->info("Webhook set to {$url}.");

        return self::SUCCESS;
    }
}
