<?php

declare(strict_types=1);

use App\Features\Telegram\Api\Controllers\TelegramWebhookController;
use App\Features\Telegram\Jobs\HandleTelegramUpdateJob;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use App\Shared\Http\RateLimiters;
use Illuminate\Bus\Dispatcher as BusDispatcher;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;

use function Pest\Laravel\postJson;

/**
 * @return array<string, mixed>
 */
function webhookUpdate(int $updateId = 100): array
{
    return ['update_id' => $updateId, 'message' => ['message_id' => 1, 'chat' => ['id' => -100, 'type' => 'supergroup'], 'text' => '/standings']];
}

beforeEach(function (): void {
    TelegramWorld::boot();
    Queue::fake();
});

it('accepts an update with the secret header, answers 200 with no body and queues it', function (): void {
    postJson('/api/v1/telegram/webhook', webhookUpdate(), [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET])
        ->assertOk()
        ->assertContent('');

    Queue::assertPushed(HandleTelegramUpdateJob::class, fn (HandleTelegramUpdateJob $job): bool => $job->update->updateId === 100 && $job->update->text === '/standings');
});

it('refuses a call without the exact secret before any work', function (?string $secret): void {
    $headers = $secret === null ? [] : [TelegramWebhookController::SECRET_HEADER => $secret];

    postJson('/api/v1/telegram/webhook', webhookUpdate(), $headers)->assertForbidden()->assertContent('');

    Queue::assertNothingPushed();
})->with(['missing' => null, 'wrong' => 'guess', 'prefix of the secret' => 'test-webhook', 'empty' => '']);

it('refuses every call while no secret is configured', function (): void {
    config(['services.telegram.webhook_secret' => '']);

    postJson('/api/v1/telegram/webhook', webhookUpdate(), [TelegramWebhookController::SECRET_HEADER => ''])->assertForbidden();

    Queue::assertNothingPushed();
});

it('handles a repeated update id once', function (): void {
    foreach ([1, 2] as $attempt) {
        postJson('/api/v1/telegram/webhook', webhookUpdate(55), [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET])->assertOk();
    }

    Queue::assertPushed(HandleTelegramUpdateJob::class, 1);
});

it('answers 200 and queues nothing for an update it does not handle', function (): void {
    postJson('/api/v1/telegram/webhook', ['update_id' => 3, 'edited_message' => []], [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET])->assertOk();

    Queue::assertNothingPushed();
});

it('limits the webhook route per address', function (): void {
    foreach (range(1, RateLimiters::TELEGRAM_WEBHOOK_PER_MINUTE) as $attempt) {
        postJson('/api/v1/telegram/webhook', [], [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET]);
    }

    postJson('/api/v1/telegram/webhook', webhookUpdate(), [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET])->assertTooManyRequests();
});

it('accepts the same update again when queueing it failed, so the retry of Telegram is not lost', function (): void {
    app()->instance(Dispatcher::class, new class(app()) extends BusDispatcher
    {
        public function dispatch(mixed $command): never
        {
            throw new RuntimeException('queue down');
        }
    });

    postJson('/api/v1/telegram/webhook', webhookUpdate(77), [TelegramWebhookController::SECRET_HEADER => TelegramWorld::SECRET])->assertServerError();

    expect(Cache::has('telegram-update:77'))->toBeFalse();
});
