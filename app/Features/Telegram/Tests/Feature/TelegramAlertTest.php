<?php

declare(strict_types=1);

use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\Telegram\Actions\SendTelegramAlertAction;
use App\Features\Telegram\Listeners\SendTelegramAlertOnPrepared;
use App\Features\Telegram\Tests\Support\TelegramSettings;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Database\Factories\ResultVersionFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @return array<string, string>
 */
function telegramRows(): array
{
    $rows = [];

    foreach (NotificationLogEntry::query()->where('channel', 'telegram')->orderBy('recipient_type')->get() as $entry) {
        $rows[$entry->recipient_type] = $entry->status->value.($entry->error === null ? '' : ': '.$entry->error);
    }

    return $rows;
}

/**
 * @return list<int>
 */
function telegramChats(): array
{
    $chats = [];

    foreach (Http::recorded() as [$request]) {
        $chats[] = is_numeric($request['chat_id']) ? (int) $request['chat_id'] : 0;
    }

    sort($chats);

    return $chats;
}

function tabulatorAlert(MatrixWorld $world): NotificationPrepared
{
    return new NotificationPrepared(Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator'));
}

function alertWorld(): MatrixWorld
{
    $world = MatrixWorld::create();
    TelegramWorld::boot('2026-12-14 06:00:00');
    TelegramSettings::use();
    NotificationWorld::recordBroadcasts();

    return $world;
}

it('sends a submitted result to the tabulator, organizer and publication groups and logs each attempt', function (): void {
    $world = alertWorld();
    event($world->event('result_submitted'));

    expect(telegramChats())->toBe([(int) TelegramSettings::PUBLICATION_CHAT, (int) TelegramSettings::ORGANIZER_CHAT, (int) TelegramSettings::TABULATOR_CHAT])
        ->and(telegramRows())->toBe([
            'telegram.organizer' => 'sent',
            'telegram.publication' => 'sent',
            'telegram.tabulator' => 'sent',
        ]);

    Http::assertSent(fn (Request $request): bool => is_string($request['text']) && str_starts_with($request['text'], '<b>[SUBMITTED]</b> Basketball (Sports)'));
});

it('sends a system alert to the admin group only', function (): void {
    $world = alertWorld();
    event($world->event('health_alert'));

    expect(telegramChats())->toBe([(int) TelegramSettings::ADMIN_CHAT])
        ->and(telegramRows())->toBe(['telegram.admin' => 'sent']);
});

it('never sends the judge part of a notification to Telegram', function (): void {
    $world = alertWorld();
    event($world->event('judge_unlocked'));

    expect(telegramChats())->toBe([(int) TelegramSettings::ORGANIZER_CHAT, (int) TelegramSettings::TABULATOR_CHAT])
        ->and(array_keys(telegramRows()))->toBe(['telegram.organizer', 'telegram.tabulator']);
});

it('skips every group while the flag is off', function (): void {
    $world = alertWorld();
    TelegramSettings::use(enabled: false);

    event($world->event('result_approved'));

    Http::assertNothingSent();
    expect(array_values(array_unique(telegramRows())))->toBe(['skipped: '.SendTelegramAlertAction::DISABLED_REASON]);
});

it('skips every group while the bot token is missing', function (): void {
    $world = alertWorld();
    config(['services.telegram.token' => '']);

    event($world->event('result_approved'));

    Http::assertNothingSent();
    expect(array_values(array_unique(telegramRows())))->toBe(['skipped: '.SendTelegramAlertAction::NOT_CONFIGURED_REASON]);
});

it('writes nothing for a role without a group', function (): void {
    $world = alertWorld();
    TelegramSettings::use(chats: ['tabulator' => TelegramSettings::TABULATOR_CHAT]);

    event($world->event('result_approved'));

    expect(telegramChats())->toBe([(int) TelegramSettings::TABULATOR_CHAT])
        ->and(telegramRows())->toBe(['telegram.tabulator' => 'sent']);
});

it('waits for the retry hint of a 429 and logs the failed attempt', function (): void {
    $world = alertWorld();
    TelegramWorld::respond(['ok' => false, 'parameters' => ['retry_after' => 9]], 429);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($world));

    $listener->assertReleased(9);

    expect(telegramRows())->toBe(['telegram.tabulator' => 'failed: TelegramRateLimitedException: Telegram rate limit reached. Retry after 9 s.']);
});

it('fails at once without retrying when the bot was removed from the group', function (): void {
    $world = alertWorld();
    TelegramWorld::respond(['ok' => false, 'description' => 'Forbidden: bot was kicked from the supergroup chat'], 403);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($world));

    $listener->assertFailed();

    expect(telegramRows()['telegram.tabulator'])->toStartWith('failed: TelegramApiException: Telegram refused sendMessage with 403');
});

it('rethrows a temporary failure so the queue retries it', function (): void {
    $world = alertWorld();
    TelegramWorld::respond(['ok' => false, 'description' => 'Bad Gateway'], 502);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    expect(fn () => $listener->handle(tabulatorAlert($world)))->toThrow(RuntimeException::class);
    expect(telegramRows()['telegram.tabulator'])->toStartWith('failed:');
});

it('holds a second message to the same group inside one second', function (): void {
    $world = alertWorld();
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($world));
    $listener->handle(tabulatorAlert($world));

    $listener->assertReleased(1);

    expect(Http::recorded())->toHaveCount(1);
});

/**
 * @return list<string>
 */
function sentTexts(): array
{
    $texts = [];

    foreach (Http::recorded() as [$request]) {
        $texts[] = is_string($request['text']) ? $request['text'] : '';
    }

    return $texts;
}

function storedBasketballResult(MatrixWorld $world): void
{
    ResultVersionFactory::new()->forEvent($world->eventId)->submitted()->withEntries([
        ['event_entry_id' => $world->entryId, 'rank' => 1, 'raw_score' => '20'],
        ['event_entry_id' => NotificationWorld::entry($world->eventId, 'CEAT'), 'rank' => 2, 'raw_score' => '18'],
    ])->createOne(['id' => MatrixWorld::VERSION_ID]);
}

it('shows the stored result of a submitted version to every group at once', function (): void {
    $world = alertWorld();
    storedBasketballResult($world);

    event($world->event('result_submitted'));

    $texts = sentTexts();

    expect($texts)->toHaveCount(3);

    foreach ($texts as $text) {
        expect($text)->toStartWith('<b>[SUBMITTED]</b>')->toContain("<b>BASKETBALL FINAL RESULTS</b>\n\nChampion: <b>BC</b>");
    }
});

it('keeps an under review alert to the event, the scope and the status', function (): void {
    $world = alertWorld();
    storedBasketballResult($world);

    event($world->event('result_opened_for_review'));

    $texts = sentTexts();

    expect($texts)->toHaveCount(2);

    foreach ($texts as $text) {
        expect($text)->toBe('<b>[UNDER REVIEW]</b> Basketball · Final ranking');
    }
});
