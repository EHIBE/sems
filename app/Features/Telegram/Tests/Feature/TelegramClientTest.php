<?php

declare(strict_types=1);

use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Exceptions\TelegramApiException;
use App\Features\Telegram\Exceptions\TelegramRateLimitedException;
use App\Features\Telegram\Support\TelegramClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Support\Thrown;

beforeEach(function (): void {
    config(['services.telegram.token' => 'TEST-TOKEN']);
    Http::preventStrayRequests();
});

it('posts the method as JSON to the fixed Bot API host and returns the result', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 9]])]);

    $result = app(TelegramClient::class)->call('sendMessage', ['chat_id' => -100, 'text' => 'Hi']);

    expect($result)->toBe(['message_id' => 9]);
    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.telegram.org/botTEST-TOKEN/sendMessage'
        && $request->method() === 'POST'
        && $request['chat_id'] === -100);
});

it('sends a reply as HTML with link previews off and the inline keyboard', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);

    app(TelegramClient::class)->send(-100, new TelegramReply('<b>Hi</b>', [[['text' => 'Go', 'callback_data' => 'v1:help']]]));

    Http::assertSent(fn (Request $request): bool => $request['parse_mode'] === 'HTML'
        && $request['link_preview_options'] === ['is_disabled' => true]
        && $request['reply_markup'] === ['inline_keyboard' => [[['text' => 'Go', 'callback_data' => 'v1:help']]]]);
});

it('throws the retry hint of a 429', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 429, 'description' => 'Too Many Requests', 'parameters' => ['retry_after' => 7]], 429)]);

    $exception = Thrown::by(fn (): mixed => app(TelegramClient::class)->call('sendMessage'), TelegramRateLimitedException::class);

    expect($exception->retryAfter)->toBe(7);
});

it('reports a refused call as permanent, and a server error as temporary', function (int $status, bool $permanent): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Forbidden: bot was kicked from the group chat'], $status)]);

    $exception = Thrown::by(fn (): mixed => app(TelegramClient::class)->call('sendMessage'), TelegramApiException::class);

    expect($exception->isPermanent())->toBe($permanent)
        ->and($exception->getMessage())->not->toContain('TEST-TOKEN');
})->with([
    'blocked or removed' => [403, true],
    'bad request' => [400, true],
    'server error' => [502, false],
]);

it('names the new chat id when a group became a supergroup', function (): void {
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'Bad Request: group chat was upgraded to a supergroup chat', 'parameters' => ['migrate_to_chat_id' => -1009876543210]], 400)]);

    $exception = Thrown::by(fn (): mixed => app(TelegramClient::class)->call('sendMessage'), TelegramApiException::class);

    expect($exception->getMessage())->toContain('-1009876543210')
        ->and($exception->isPermanent())->toBeTrue();
});

it('never carries the token in the error of an unreachable API', function (): void {
    Http::fake(fn (): never => throw new ConnectionException('cURL error 28 for https://api.telegram.org/botTEST-TOKEN/sendMessage'));

    $exception = Thrown::by(fn (): mixed => app(TelegramClient::class)->call('sendMessage'), TelegramApiException::class);

    expect($exception->getMessage())->toBe('Telegram could not be reached for sendMessage.')
        ->and($exception->getPrevious())->toBeNull()
        ->and($exception->isPermanent())->toBeFalse();
});

it('refuses to call without a token', function (): void {
    config(['services.telegram.token' => '']);

    expect(app(TelegramClient::class)->isConfigured())->toBeFalse()
        ->and(fn (): mixed => app(TelegramClient::class)->call('getMe'))->toThrow(TelegramApiException::class, 'The Telegram bot token is not set.');

    Http::assertNothingSent();
});
