<?php

declare(strict_types=1);

use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\TelegramText;
use App\Features\Telegram\Tests\Support\TelegramWorld;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    TelegramWorld::boot();
});

it('formats an alert as status, event, summary and edition with Manila time and an Open button', function (): void {
    $reply = app(MessageFormatter::class)->alert(new NotificationMessage(
        type: NotificationType::ResultApproved,
        editionId: 3,
        editionName: 'Vivo Marista 2026',
        eventName: 'Basketball',
        category: 'Sports',
        status: 'Verified',
        summary: 'Basketball final ranking verified. Public release at 16:05.',
        url: 'https://sems.example/tabulator/review/502',
        occurredAt: CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'),
    ));

    expect($reply->text)->toBe("<b>[VERIFIED]</b> Basketball (Sports)\nBasketball final ranking verified. Public release at 16:05.\nVivo Marista 2026, 14:05")
        ->and($reply->keyboard)->toBe([[['text' => 'Open', 'url' => 'https://sems.example/tabulator/review/502']]]);
});

it('escapes every stored text of an alert', function (): void {
    $reply = app(MessageFormatter::class)->alert(new NotificationMessage(
        type: NotificationType::ResultSubmitted,
        editionId: 3,
        editionName: 'A & B',
        eventName: '<script>Chess</script>',
        category: 'Mind "Games"',
        status: 'Submitted',
        summary: 'Score <b>1</b> & 2',
        url: 'https://sems.example/x',
        occurredAt: CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'),
    ));

    expect($reply->text)->not->toContain('<script>')
        ->and($reply->text)->toContain('&lt;script&gt;Chess&lt;/script&gt; (Mind &quot;Games&quot;)')
        ->and($reply->text)->toContain('Score &lt;b&gt;1&lt;/b&gt; &amp; 2')
        ->and($reply->text)->toContain('A &amp; B');
});

it('drops whole blocks to stay inside the message limit', function (): void {
    $blocks = array_map(static fn (int $index): string => '<b>'.str_repeat('x', 100).$index.'</b>', range(1, 60));

    $reply = TelegramText::reply($blocks);

    expect(strlen($reply->text))->toBeLessThanOrEqual(TelegramText::MAX_BYTES)
        ->and($reply->text)->toEndWith('<i>More not shown.</i>')
        ->and(substr_count($reply->text, '<b>'))->toBe(substr_count($reply->text, '</b>'));
});

it('keeps callback data inside 64 bytes', function (): void {
    $button = TelegramText::button(str_repeat('Very long event name ', 10), 'results', str_repeat('9', 80));

    expect(strlen($button['callback_data']))->toBeLessThanOrEqual(TelegramText::MAX_CALLBACK_BYTES)
        ->and($button['callback_data'])->toBe('v1:results')
        ->and(mb_strlen($button['text']))->toBeLessThanOrEqual(TelegramText::MAX_BUTTON_TEXT);
});
