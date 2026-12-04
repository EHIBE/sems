<?php

declare(strict_types=1);

use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Enums\NotificationType;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryTag;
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

function resultMessage(NotificationType $type, string $status): NotificationMessage
{
    return new NotificationMessage($type, 3, 'Vivo Marista 2026', 'Basketball (Men)', 'Sports', $status, 'Basketball (Men) round result submitted.', 'https://sems.example/publication', CarbonImmutable::parse('2026-12-14 06:05:00', 'UTC'));
}

function championshipGame(): SummaryInput
{
    return new SummaryInput('Basketball (Men)', 'Sports', 'Championship Game', SummaryTag::Submitted, [
        new SummaryLine('BC', EntryStatus::Competing, 1, '84', [20, 22, 18, 24], '#C8102E'),
        new SummaryLine('CEAT', EntryStatus::Competing, 2, '72', [18, 20, 16, 18], '#F26B0F'),
    ], null, null, isMatch: true, periodLabel: 'Quarter', regularPeriods: 4);
}

it('opens a result alert with the status and shows the matchup, the score and the winner at once', function (): void {
    $reply = app(MessageFormatter::class)->alert(resultMessage(NotificationType::ResultSubmitted, 'Submitted'), championshipGame());

    expect($reply->text)->toBe("<b>[SUBMITTED]</b>\n🎯 <b>SPORTS EVENTS</b>\n<b>BASKETBALL (MEN)</b>\nChampionship Game\n\n<pre>BC vs. CEAT\n84     72</pre>\nWinner: <b>BC</b> ❤️\nQ1 20-18, Q2 22-20, Q3 18-16, Q4 24-18")
        ->and($reply->keyboard)->toBe([[['text' => 'Open', 'url' => 'https://sems.example/publication']]]);
});

it('lists a final ranking as champion and runners up with the colour of each team', function (): void {
    $ranking = new SummaryInput('Basketball (Men)', 'Sports', null, SummaryTag::Verified, [
        new SummaryLine('CEAS', EntryStatus::Competing, 4, null, null, '#111111'),
        new SummaryLine('BC', EntryStatus::Competing, 1, null, null, '#C8102E'),
        new SummaryLine('CHS', EntryStatus::Competing, 3, null, null, '#FFFFFF'),
        new SummaryLine('CEAT', EntryStatus::Competing, 2, null, null, '#F26B0F'),
        new SummaryLine('SHS', EntryStatus::Disqualified, null, null, null, '#FFD400'),
    ], null, null);

    $reply = app(MessageFormatter::class)->alert(resultMessage(NotificationType::ResultApproved, 'Verified'), $ranking);

    expect($reply->text)->toBe("<b>[VERIFIED]</b>\n🎯 <b>SPORTS EVENTS</b>\n<b>BASKETBALL (MEN) FINAL RESULTS</b>\n\nChampion: <b>BC</b> ❤️\n1st Runner Up: <b>CEAT</b> 🧡\n2nd Runner Up: <b>CHS</b> 🤍\n3rd Runner Up: <b>CEAS</b> 🖤\nSHS (disqualified)");
});

it('keeps every other result alert to the event, the round and the status', function (NotificationType $type, string $status, string $tag): void {
    $reply = app(MessageFormatter::class)->alert(resultMessage($type, $status), championshipGame());

    expect($reply->text)->toBe("<b>[{$tag}]</b> Basketball (Men) · Championship Game");
})->with([
    'under review' => [NotificationType::ResultUnderReview, 'Under review', 'UNDER REVIEW'],
    'rejected' => [NotificationType::ResultRejected, 'Rejected', 'REJECTED'],
    'reopened' => [NotificationType::ResultReopened, 'Reopened', 'REOPENED'],
]);

it('escapes hostile event, round and team names in a result alert', function (): void {
    $hostile = new SummaryInput('<script>x</script>', 'A & B', '<b>R1</b>', SummaryTag::Submitted, [
        new SummaryLine('<i>BC</i>', EntryStatus::Competing, 1, '2'),
        new SummaryLine('C&D', EntryStatus::Competing, 2, '1'),
    ], null, null, isMatch: true);

    $text = app(MessageFormatter::class)->alert(resultMessage(NotificationType::ResultSubmitted, 'Submitted'), $hostile)->text;

    expect(str_contains($text, '<script>') || str_contains($text, '<i>BC</i>') || str_contains($text, '<b>R1</b>'))->toBeFalse();
    expect($text)->toContain('&lt;SCRIPT&gt;X&lt;/SCRIPT&gt;')->toContain('A &amp; B EVENTS')->toContain('C&amp;D')->toContain('&lt;i&gt;BC&lt;/i&gt;');
});
