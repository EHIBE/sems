<?php

declare(strict_types=1);

namespace App\Features\Telegram\Api\Controllers;

use App\Features\Telegram\DTOs\TelegramUpdate;
use App\Features\Telegram\Jobs\HandleTelegramUpdateJob;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Psr\Log\LoggerInterface;
use Throwable;

final class TelegramWebhookController
{
    public const string SECRET_HEADER = 'X-Telegram-Bot-Api-Secret-Token';

    public const int REPLAY_WINDOW_SECONDS = 86400;

    public function __invoke(Request $request, Config $config, Cache $cache, Dispatcher $bus, LoggerInterface $logger): Response
    {
        $secret = $config->get('services.telegram.webhook_secret');
        $given = $request->header(self::SECRET_HEADER);

        if (! is_string($secret) || $secret === '' || ! is_string($given) || ! hash_equals($secret, $given)) {
            $logger->warning('Telegram webhook refused: missing or wrong secret token.', ['ip' => $request->ip()]);

            return new Response('', Response::HTTP_FORBIDDEN);
        }

        $update = TelegramUpdate::fromPayload($request->json()->all());

        if ($update instanceof TelegramUpdate && $cache->add('telegram-update:'.$update->updateId, true, self::REPLAY_WINDOW_SECONDS)) {
            try {
                $bus->dispatch(new HandleTelegramUpdateJob($update));
            } catch (Throwable $throwable) {
                $cache->forget('telegram-update:'.$update->updateId);

                throw $throwable;
            }
        }

        return new Response('', Response::HTTP_OK);
    }
}
