<?php

declare(strict_types=1);

use App\Features\Telegram\Console\PollTelegramUpdatesCommand;
use App\Features\Telegram\Providers\TelegramFeatureProvider;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

/**
 * @param  array<string, mixed>  $parameters
 */
function telegramCommand(string $command, array $parameters = []): PendingCommand
{
    $pending = artisan($command, $parameters);
    assert($pending instanceof PendingCommand);

    return $pending;
}

beforeEach(function (): void {
    TelegramWorld::boot();
});

function readyForWebhook(string $botUsername = 'sems_test_bot'): void
{
    config(['app.url' => 'https://sems.example', 'services.telegram.webhook_secret' => 'a-long-enough-secret_123']);
    url()->forceRootUrl('https://sems.example');
    url()->forceScheme('https');
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 1, 'is_bot' => true, 'username' => $botUsername]]),
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true]),
    ]);
}

it('points the bot at the webhook route with the secret and the two update kinds', function (string $configuredUsername): void {
    readyForWebhook();
    config(['services.telegram.username' => $configuredUsername]);

    telegramCommand('sems:telegram:webhook')->expectsOutput('Webhook set to https://sems.example/api/v1/telegram/webhook.')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/setWebhook')
        && $request['url'] === 'https://sems.example/api/v1/telegram/webhook'
        && $request['secret_token'] === 'a-long-enough-secret_123'
        && $request['allowed_updates'] === ['message', 'callback_query']);
})->with(['as BotFather shows it' => 'sems_test_bot', 'with an @' => '@SEMS_Test_Bot']);

it('refuses to set the webhook when the bot username does not match the token', function (string $configuredUsername): void {
    readyForWebhook('real_sems_bot');
    config(['services.telegram.username' => $configuredUsername]);

    telegramCommand('sems:telegram:webhook')->expectsOutputToContain('Set TELEGRAM_BOT_USERNAME=real_sems_bot')->assertFailed();

    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/setWebhook'));
})->with(['wrong' => 'sems_test_bot', 'empty' => '']);

it('refuses to set the webhook without a valid secret or over plain http', function (string $url, string $secret): void {
    url()->forceRootUrl($url);
    url()->forceScheme((string) parse_url($url, PHP_URL_SCHEME));
    config(['services.telegram.webhook_secret' => $secret]);

    telegramCommand('sems:telegram:webhook')->assertFailed();

    Http::assertNothingSent();
})->with([
    'short secret' => ['https://sems.example', 'short'],
    'secret with spaces' => ['https://sems.example', 'has spaces in the secret'],
    'plain http' => ['http://sems.example', 'a-long-enough-secret_123'],
]);

it('removes the webhook', function (): void {
    telegramCommand('sems:telegram:webhook', ['--delete' => true])->expectsOutput('Webhook removed.')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/deleteWebhook'));
});

it('publishes every registered command with its description', function (): void {
    telegramCommand('sems:telegram:commands')->expectsOutput('Registered '.count(TelegramFeatureProvider::COMMANDS).' commands.')->assertSuccessful();

    Http::assertSent(function (Request $request): bool {
        $commands = $request['commands'];

        return str_ends_with($request->url(), '/setMyCommands')
            && is_array($commands)
            && count($commands) === count(TelegramFeatureProvider::COMMANDS)
            && $commands[0] === ['command' => 'start', 'description' => 'What this bot does'];
    });
});

it('reports a refused Telegram call as a failure without the token', function (): void {
    TelegramWorld::respond(['ok' => false, 'description' => 'Unauthorized'], 401);

    telegramCommand('sems:telegram:commands')->expectsOutputToContain('Telegram refused setMyCommands with 401')->doesntExpectOutputToContain(TelegramWorld::TOKEN)->assertFailed();
});

it('drains waiting updates once, answers them and remembers the offset', function (): void {
    Http::swap(new Factory);
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/getUpdates' => Http::sequence()
            ->push(['ok' => true, 'result' => [
                ['update_id' => 10, 'message' => ['chat' => ['id' => 42, 'type' => 'private'], 'text' => '/help']],
                ['update_id' => 11, 'edited_message' => []],
            ]])
            ->push(['ok' => true, 'result' => []]),
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => true]),
    ]);

    telegramCommand('sems:telegram:poll')->expectsOutput('Handled 1 updates.')->assertSuccessful();

    expect(Cache::get(PollTelegramUpdatesCommand::OFFSET_KEY))->toBe(12);
    Http::assertSent(fn (Request $request): bool => str_ends_with($request->url(), '/sendMessage') && $request['chat_id'] === 42);
});

it('refuses to poll outside local machines', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    telegramCommand('sems:telegram:poll')->assertFailed();

    Http::assertNothingSent();
});
