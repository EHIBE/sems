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
        $chats[] = (int) $request['chat_id'];
    }

    sort($chats);

    return $chats;
}

function tabulatorAlert(MatrixWorld $world): NotificationPrepared
{
    return new NotificationPrepared(Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator'));
}

beforeEach(function (): void {
    $this->world = MatrixWorld::create();
    $this->freshWorld = false;
    TelegramWorld::boot('2026-12-14 06:00:00');
    TelegramSettings::use();
    NotificationWorld::recordBroadcasts();
});

it('sends a submitted result to the tabulator, organizer and publication groups and logs each attempt', function (): void {
    event($this->world->event('result_submitted'));

    expect(telegramChats())->toBe([(int) TelegramSettings::PUBLICATION_CHAT, (int) TelegramSettings::ORGANIZER_CHAT, (int) TelegramSettings::TABULATOR_CHAT])
        ->and(telegramRows())->toBe([
            'telegram.organizer' => 'sent',
            'telegram.publication' => 'sent',
            'telegram.tabulator' => 'sent',
        ]);

    Http::assertSent(fn (Request $request): bool => str_starts_with((string) $request['text'], '<b>[SUBMITTED]</b> Basketball (Sports)'));
});

it('sends a system alert to the admin group only', function (): void {
    event($this->world->event('health_alert'));

    expect(telegramChats())->toBe([(int) TelegramSettings::ADMIN_CHAT])
        ->and(telegramRows())->toBe(['telegram.admin' => 'sent']);
});

it('never sends the judge part of a notification to Telegram', function (): void {
    event($this->world->event('judge_unlocked'));

    expect(telegramChats())->toBe([(int) TelegramSettings::ORGANIZER_CHAT, (int) TelegramSettings::TABULATOR_CHAT])
        ->and(array_keys(telegramRows()))->toBe(['telegram.organizer', 'telegram.tabulator']);
});

it('skips every group while the flag is off', function (): void {
    TelegramSettings::use(enabled: false);

    event($this->world->event('result_approved'));

    Http::assertNothingSent();
    expect(array_values(array_unique(telegramRows())))->toBe(['skipped: '.SendTelegramAlertAction::DISABLED_REASON]);
});

it('skips every group while the bot token is missing', function (): void {
    config(['services.telegram.token' => '']);

    event($this->world->event('result_approved'));

    Http::assertNothingSent();
    expect(array_values(array_unique(telegramRows())))->toBe(['skipped: '.SendTelegramAlertAction::NOT_CONFIGURED_REASON]);
});

it('writes nothing for a role without a group', function (): void {
    TelegramSettings::use(chats: ['tabulator' => TelegramSettings::TABULATOR_CHAT]);

    event($this->world->event('result_approved'));

    expect(telegramChats())->toBe([(int) TelegramSettings::TABULATOR_CHAT])
        ->and(telegramRows())->toBe(['telegram.tabulator' => 'sent']);
});

it('waits for the retry hint of a 429 and logs the failed attempt', function (): void {
    TelegramWorld::respond(['ok' => false, 'parameters' => ['retry_after' => 9]], 429);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($this->world));

    $listener->assertReleased(9);

    expect(telegramRows())->toBe(['telegram.tabulator' => 'failed: TelegramRateLimitedException: Telegram rate limit reached. Retry after 9 s.']);
});

it('fails at once without retrying when the bot was removed from the group', function (): void {
    TelegramWorld::respond(['ok' => false, 'description' => 'Forbidden: bot was kicked from the supergroup chat'], 403);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($this->world));

    $listener->assertFailed();

    expect(telegramRows()['telegram.tabulator'])->toStartWith('failed: TelegramApiException: Telegram refused sendMessage with 403');
});

it('rethrows a temporary failure so the queue retries it', function (): void {
    TelegramWorld::respond(['ok' => false, 'description' => 'Bad Gateway'], 502);
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    expect(fn () => $listener->handle(tabulatorAlert($this->world)))->toThrow(RuntimeException::class);
    expect(telegramRows()['telegram.tabulator'])->toStartWith('failed:');
});

it('holds a second message to the same group inside one second', function (): void {
    $listener = app(SendTelegramAlertOnPrepared::class)->withFakeQueueInteractions();

    $listener->handle(tabulatorAlert($this->world));
    $listener->handle(tabulatorAlert($this->world));

    $listener->assertReleased(1);

    expect(Http::recorded())->toHaveCount(1);
});
