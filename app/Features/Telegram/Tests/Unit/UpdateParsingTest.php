<?php

declare(strict_types=1);

use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramUpdate;
use App\Features\Telegram\Enums\ChatKind;

/**
 * @return array<string, mixed>
 */
function messageUpdate(string $text, string $type = 'private', int $chatId = 42): array
{
    return ['update_id' => 7, 'message' => ['message_id' => 1, 'chat' => ['id' => $chatId, 'type' => $type], 'text' => $text]];
}

/**
 * @return array<string, mixed>
 */
function callbackUpdate(mixed $data): array
{
    return ['update_id' => 8, 'callback_query' => ['id' => 'cb-1', 'data' => $data, 'message' => ['message_id' => 3, 'chat' => ['id' => -100, 'type' => 'supergroup']]]];
}

it('reads a text message from a private chat, a group and a supergroup', function (string $type, ChatKind $kind): void {
    $update = TelegramUpdate::fromPayload(messageUpdate('/standings', $type));

    expect($update)->toEqual(new TelegramUpdate(7, 42, $kind, '/standings'))
        ->and($update?->isCallback())->toBeFalse();
})->with([
    'private' => ['private', ChatKind::Private],
    'group' => ['group', ChatKind::Group],
    'supergroup' => ['supergroup', ChatKind::Supergroup],
]);

it('reads a button press with its callback id', function (): void {
    expect(TelegramUpdate::fromPayload(callbackUpdate('v1:results:17.0')))->toEqual(new TelegramUpdate(8, -100, ChatKind::Supergroup, 'v1:results:17.0', 'cb-1'));
});

it('reads the sender username of a message and of a button press', function (): void {
    $message = ['update_id' => 7, 'message' => ['chat' => ['id' => 42, 'type' => 'private'], 'from' => ['id' => 9, 'username' => 'Artoria_910'], 'text' => '/pending']];
    $press = ['update_id' => 8, 'callback_query' => ['id' => 'cb-1', 'data' => 'v1:pending', 'from' => ['id' => 9, 'username' => 'artoria_910'], 'message' => ['chat' => ['id' => -100, 'type' => 'supergroup']]]];

    expect(TelegramUpdate::fromPayload($message)?->username)->toBe('Artoria_910')
        ->and(TelegramUpdate::fromPayload($press)?->username)->toBe('artoria_910')
        ->and(TelegramUpdate::fromPayload(messageUpdate('/pending'))?->username)->toBeNull();
});

it('ignores every other update shape', function (array $payload): void {
    expect(TelegramUpdate::fromPayload($payload))->toBeNull();
})->with([
    'no update id' => [['message' => messageUpdate('/help')['message']]],
    'a channel post' => [messageUpdate('/help', 'channel')],
    'a photo without text' => [['update_id' => 1, 'message' => ['chat' => ['id' => 1, 'type' => 'private'], 'photo' => []]]],
    'an edited message' => [['update_id' => 1, 'edited_message' => messageUpdate('/help')['message']]],
    'a chat id as text' => [['update_id' => 1, 'message' => ['chat' => ['id' => '1', 'type' => 'private'], 'text' => '/help']]],
    'text above 200 characters' => [messageUpdate('/results '.str_repeat('a', 200))],
    'a callback without data' => [callbackUpdate(null)],
    'an inline query' => [['update_id' => 1, 'inline_query' => ['id' => 'x', 'query' => 'standings']]],
]);

it('parses a command, its argument and a mention of this bot', function (string $text, string $command, string $argument): void {
    $request = BotRequest::fromUpdate(new TelegramUpdate(1, 42, ChatKind::Group, $text), 'sems_test_bot');

    expect($request)->toEqual(new BotRequest(42, ChatKind::Group, $command, $argument));
})->with([
    'bare' => ['/standings', 'standings', ''],
    'with argument' => ['/results basketball men', 'results', 'basketball men'],
    'with spacing' => ["/results   chess \n ", 'results', 'chess'],
    'addressed to this bot' => ['/schedule@SEMS_Test_Bot tomorrow', 'schedule', 'tomorrow'],
]);

it('ignores plain text, commands for another bot and malformed commands', function (string $text): void {
    expect(BotRequest::fromUpdate(new TelegramUpdate(1, 42, ChatKind::Group, $text), 'sems_test_bot'))->toBeNull();
})->with(['hello', '/standings@other_bot', '/Standings', '/'.str_repeat('a', 33), '/stand-ings']);

it('caps an argument at 64 characters', function (): void {
    $request = BotRequest::fromUpdate(new TelegramUpdate(1, 42, ChatKind::Private, '/results '.str_repeat('é', 100)), 'sems_test_bot');

    expect(mb_strlen((string) $request?->argument))->toBe(BotRequest::MAX_ARGUMENT_LENGTH);
});

it('parses versioned button data and refuses anything else', function (string $data, ?string $command, string $argument): void {
    $request = BotRequest::fromUpdate(new TelegramUpdate(1, -100, ChatKind::Supergroup, $data, 'cb'), 'sems_test_bot');

    expect($request?->command)->toBe($command)
        ->and($request->argument ?? '')->toBe($argument);
})->with([
    'command' => ['v1:standings', 'standings', ''],
    'with argument' => ['v1:results:17.2', 'results', '17.2'],
    'old version' => ['v0:standings', null, ''],
    'injected spaces' => ['v1:results:a b', null, ''],
    'html' => ['v1:department:<b>', null, ''],
]);
