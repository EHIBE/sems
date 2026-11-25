<?php

declare(strict_types=1);

use App\Features\Telegram\DTOs\TelegramUpdate;
use App\Features\Telegram\Enums\ChatKind;
use App\Features\Telegram\Jobs\HandleTelegramUpdateJob;
use App\Features\Telegram\Providers\TelegramFeatureProvider;
use App\Features\Telegram\Support\ChatThrottle;
use App\Features\Telegram\Support\Commands\StartCommand;
use App\Features\Telegram\Support\UpdateDispatcher;
use App\Features\Telegram\Tests\Support\BoardWorld;
use App\Features\Telegram\Tests\Support\TelegramSettings;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @return list<string>
 */
function sentMethods(): array
{
    return array_values(array_map(static fn (array $pair): string => basename($pair[0]->url()), Http::recorded()->all()));
}

beforeEach(function (): void {
    TelegramWorld::boot();
});

it('answers a command in the chat it came from', function (): void {
    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, -100, ChatKind::Group, '/help@sems_test_bot'));

    Http::assertSent(fn (Request $request): bool => $request['chat_id'] === -100 && is_string($request['text']) && str_starts_with($request['text'], '<b>Commands</b>'));
    expect(sentMethods())->toBe(['sendMessage']);
});

it('runs a button press as its command and answers the callback query', function (): void {
    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, 42, ChatKind::Private, 'v1:standings', 'cb-9'));

    expect(sentMethods())->toBe(['sendMessage', 'answerCallbackQuery']);
    Http::assertSent(fn (Request $request): bool => ($request['callback_query_id'] ?? null) === 'cb-9');
});

it('answers an unknown command plainly and ignores plain text', function (): void {
    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, 42, ChatKind::Private, '/brackets'));
    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(2, 42, ChatKind::Private, 'hello bot'));

    expect(Http::recorded())->toHaveCount(1);
    Http::assertSent(fn (Request $request): bool => $request['text'] === UpdateDispatcher::UNKNOWN);
});

it('still answers the callback query of malformed button data', function (): void {
    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, 42, ChatKind::Private, 'v9:anything', 'cb-1'));

    expect(sentMethods())->toBe(['answerCallbackQuery']);
});

it('ignores a chat that floods commands beyond the limit', function (): void {
    $limiter = app(ChatThrottle::class);

    foreach (range(1, ChatThrottle::COMMANDS_PER_MINUTE) as $attempt) {
        $limiter->allowsCommand(42);
    }

    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, 42, ChatKind::Private, '/help'));

    Http::assertNothingSent();
});

it('lists every registered command in help and greets with the same menu on start', function (): void {
    $help = BoardWorld::ask('help');
    $start = BoardWorld::ask('start');

    expect(substr_count($help->text, "\n/"))->toBe(count(TelegramFeatureProvider::COMMANDS))
        ->and($help->text)->not->toContain('/brackets')
        ->and($start->text)->toStartWith(StartCommand::WELCOME)
        ->and($start->keyboard)->toBe($help->keyboard)
        ->and($help->keyboard[0][0])->toBe(['text' => 'Standings', 'callback_data' => 'v1:standings']);
});

it('releases the update job for the retry hint of a 429', function (): void {
    TelegramWorld::respond(['ok' => false, 'parameters' => ['retry_after' => 4]], 429);
    $job = new HandleTelegramUpdateJob(new TelegramUpdate(1, 42, ChatKind::Private, '/help'))->withFakeQueueInteractions();

    $job->handle(app(UpdateDispatcher::class));

    $job->assertReleased(4);
});

it('fails the update job at once when the chat refuses the bot', function (): void {
    TelegramWorld::respond(['ok' => false, 'description' => 'Forbidden: bot was blocked by the user'], 403);
    $job = new HandleTelegramUpdateJob(new TelegramUpdate(1, 42, ChatKind::Private, '/help'))->withFakeQueueInteractions();

    $job->handle(app(UpdateDispatcher::class));

    $job->assertFailed();
});

it('answers a group command addressed to the bot when the username is configured with an @', function (): void {
    config(['services.telegram.username' => '@sems_test_bot']);

    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, -100, ChatKind::Group, '/standings@sems_test_bot'));

    expect(sentMethods())->toBe(['sendMessage']);
});

it('runs a staff command only for a sender on the authorized list, whatever the case or @', function (string $configured, ?string $sender, bool $allowed): void {
    TelegramSettings::use();
    config(['services.telegram.authorized_users' => $configured]);

    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, (int) TelegramSettings::TABULATOR_CHAT, ChatKind::Supergroup, '/link', username: $sender));

    Http::assertSent(fn (Request $request): bool => ($request['text'] === UpdateDispatcher::NOT_AUTHORIZED) !== $allowed);
})->with([
    'listed' => ['artoria_910', 'artoria_910', true],
    'listed with an @ and other case' => [' @Artoria_910 ,someone_else', 'ARTORIA_910', true],
    'not listed' => ['artoria_910', 'intruder', false],
    'no username' => ['artoria_910', null, false],
    'empty list' => ['', 'artoria_910', false],
]);

it('keeps the public commands open to every sender', function (): void {
    config(['services.telegram.authorized_users' => 'artoria_910']);

    app(UpdateDispatcher::class)->dispatch(new TelegramUpdate(1, 42, ChatKind::Private, '/help', username: 'stranger'));

    Http::assertSent(fn (Request $request): bool => is_string($request['text']) && str_starts_with($request['text'], '<b>Commands</b>'));
});
