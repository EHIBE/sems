<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Notifications\Contracts\WebPushGateway;
use App\Features\Notifications\DTOs\PushReport;
use App\Features\Notifications\DTOs\PushTarget;
use GuzzleHttp\Client;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;
use RuntimeException;

final readonly class MinishlinkWebPushGateway implements WebPushGateway
{
    private const int CONNECT_TIMEOUT_SECONDS = 3;

    private const int TIMEOUT_SECONDS = 10;

    private const int TTL_SECONDS = 3600;

    public function __construct(private WebPushConfig $config) {}

    public function isConfigured(): bool
    {
        return $this->config->isConfigured();
    }

    public function send(PushTarget $target, string $payload): PushReport
    {
        if (! PushEndpoint::isAllowed($target->endpoint) || ! PushEndpoint::hasValidKeys($target->p256dh, $target->auth)) {
            return new PushReport(false, true);
        }

        $client = new Client([
            'connect_timeout' => self::CONNECT_TIMEOUT_SECONDS,
            'timeout' => self::TIMEOUT_SECONDS,
            'allow_redirects' => false,
            'http_errors' => false,
        ]);

        $push = new WebPush(
            ['VAPID' => [
                'subject' => $this->config->subject(),
                'publicKey' => $this->config->publicKey(),
                'privateKey' => $this->config->privateKey(),
            ]],
            ['TTL' => self::TTL_SECONDS],
            $client,
        );

        try {
            $report = $push->sendOneNotification(
                new Subscription($target->endpoint, $target->p256dh, $target->auth, 'aes128gcm'),
                $payload,
            );
        } catch (RuntimeException) {
            return new PushReport(false, true);
        }

        return new PushReport($report->isSuccess(), $report->isSubscriptionExpired());
    }
}
