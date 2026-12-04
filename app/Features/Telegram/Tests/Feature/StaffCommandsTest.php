<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Telegram\Enums\ChatKind;
use App\Features\Telegram\Support\Commands\PendingCommand;
use App\Features\Telegram\Tests\Support\BoardWorld;
use App\Features\Telegram\Tests\Support\TelegramSettings;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\ResultVersionFactory;

/**
 * @return array{edition: int, category: int}
 */
function pendingWorld(): array
{
    TelegramWorld::boot('2026-12-14 04:00:00');
    TelegramSettings::use();

    return ['edition' => BoardWorld::edition(), 'category' => CategoryFactory::new()->createOne(['name' => 'Sports'])->id];
}

/**
 * @param  array{edition: int, category: int}  $world
 */
function sessionToday(array $world, string $name, string $startsAt = '2026-12-14 01:00:00', bool $judged = false): int
{
    $factory = EventFactory::new()->forEdition($world['edition'])->inCategory($world['category']);
    $eventId = ($judged ? $factory->judged() : $factory)->createOne(['name' => $name])->id;
    EventSessionFactory::new()->forEvent($eventId)->startingAt($startsAt)->createOne();

    return $eventId;
}

it('tells a chat its id and that it gets no alerts yet', function (): void {
    TelegramWorld::boot();
    TelegramSettings::use();

    expect(BoardWorld::ask('link', '', -555, ChatKind::Group)->text)->toBe(
        "This chat id is <code>-555</code> (group chat).\nIt gets no staff alerts. To send a role's alerts here, an admin puts this id in System settings, Telegram groups.",
    );
});

it('names the roles whose alerts a linked group gets', function (): void {
    TelegramWorld::boot();
    TelegramSettings::use(chats: ['tabulator' => '-777', 'organizer' => '-777']);

    expect(BoardWorld::ask('link', '', -777, ChatKind::Supergroup)->text)->toEndWith('It gets the staff alerts of: Tabulator, Organizer.');
});

it('refuses pending work outside the tabulator group, the organizer group included', function (int $chatId, ChatKind $kind): void {
    pendingWorld();

    expect(BoardWorld::ask('pending', '', $chatId, $kind)->text)->toBe(PendingCommand::REFUSAL);
})->with([
    'a private chat' => [555, ChatKind::Private],
    'an unlinked group' => [-999, ChatKind::Group],
    'the publication group' => [(int) TelegramSettings::PUBLICATION_CHAT, ChatKind::Supergroup],
    'the admin group' => [(int) TelegramSettings::ADMIN_CHAT, ChatKind::Supergroup],
    'the organizer group, which sees approved results only' => [(int) TelegramSettings::ORGANIZER_CHAT, ChatKind::Supergroup],
]);

it('lists results waiting for review and events of today without a result', function (int $chatId): void {
    $world = pendingWorld();
    $waiting = sessionToday($world, 'Basketball');
    ResultVersionFactory::new()->forEvent($waiting)->submitted()->submittedAt(CarbonImmutable::parse('2026-12-14 03:18:00', 'UTC'))->createOne();
    sessionToday($world, 'Chess');
    $rejected = sessionToday($world, 'Darts');
    ResultVersionFactory::new()->forEvent($rejected)->rejected()->createOne();
    sessionToday($world, 'Later today', '2026-12-14 08:00:00');
    sessionToday($world, 'Pageant', judged: true);
    sessionToday($world, 'Yesterday', '2026-12-13 01:00:00');

    $text = BoardWorld::ask('pending', '', $chatId, ChatKind::Supergroup)->text;

    expect($text)->toBe(
        "<b>Waiting for review</b> (1)\n• Basketball (Sports) · Final ranking · ".VersionState::Submitted->label()." · 42 min\n"
        ."<b>No result yet today</b> (2)\n• Chess (Sports) · started 09:00\n• Darts (Sports) · started 09:00",
    );
})->with([(int) TelegramSettings::TABULATOR_CHAT]);

it('says so when nothing is waiting', function (): void {
    pendingWorld();

    expect(BoardWorld::ask('pending', '', (int) TelegramSettings::TABULATOR_CHAT, ChatKind::Supergroup)->text)->toBe(
        "<b>Waiting for review</b> (0)\nNo results waiting.\n<b>No result yet today</b> (0)\nEvery event played so far today has a result.",
    );
});

it('reads the review queue in a constant number of queries', function (): void {
    $world = pendingWorld();

    foreach (['A', 'B', 'C'] as $name) {
        ResultVersionFactory::new()->forEvent(sessionToday($world, $name))->submitted()->createOne();
    }

    DB::enableQueryLog();
    BoardWorld::ask('pending', '', (int) TelegramSettings::TABULATOR_CHAT, ChatKind::Supergroup);
    $three = count(DB::getQueryLog());

    foreach (['D', 'E', 'F', 'G'] as $name) {
        ResultVersionFactory::new()->forEvent(sessionToday($world, $name))->submitted()->createOne();
    }

    DB::flushQueryLog();
    BoardWorld::ask('pending', '', (int) TelegramSettings::TABULATOR_CHAT, ChatKind::Supergroup);

    expect(count(DB::getQueryLog()))->toBe($three);
});
