<?php

declare(strict_types=1);

namespace App\Features\Telegram\Jobs;

use App\Features\Telegram\DTOs\TelegramUpdate;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use App\Features\Telegram\Support\UpdateDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

final class HandleTelegramUpdateJob implements ShouldQueue
{
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 5;

    public int $maxExceptions = 2;

    /**
     * @var array<int, int>
     */
    public array $backoff = [5, 15];

    public function __construct(public readonly TelegramUpdate $update) {}

    public function handle(UpdateDispatcher $dispatcher): void
    {
        try {
            $dispatcher->dispatch($this->update);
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
