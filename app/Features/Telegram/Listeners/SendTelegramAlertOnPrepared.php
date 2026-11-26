<?php

declare(strict_types=1);

namespace App\Features\Telegram\Listeners;

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Telegram\Actions\SendTelegramAlertAction;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Queue\InteractsWithQueue;

final class SendTelegramAlertOnPrepared implements ShouldQueueAfterCommit
{
    use InteractsWithQueue;

    public int $tries = 10;

    public int $maxExceptions = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(private readonly SendTelegramAlertAction $send) {}

    public function handle(NotificationPrepared $event): void
    {
        try {
            $this->send->execute($event->plan, $this->attempts());
        } catch (TelegramRateLimitedException $exception) {
            $this->release($exception->retryAfter);
        } catch (TelegramApiException $exception) {
            if (! $exception->isPermanent()) {
                throw $exception;
            }

            $this->fail($exception);
        }
    }
}
