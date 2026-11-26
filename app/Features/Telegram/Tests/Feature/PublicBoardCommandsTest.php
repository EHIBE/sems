<?php

declare(strict_types=1);

use App\Features\Telegram\Support\Commands\ScheduleCommand;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\TelegramText;
use App\Features\Telegram\Tests\Support\BoardWorld;
use App\Features\Telegram\Tests\Support\TelegramWorld;

beforeEach(function (): void {
    TelegramWorld::boot();
});

it('lists the released standings with ranks, ties, points and a team button each', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    $reply = BoardWorld::ask('standings');

    expect($reply->text)->toBe(
        "<b>Standings</b> · NDDU Intramurals 2026\n"
        ."<pre> 1  BC         27.0 pts\n 2  CEAT       26.3 pts\n 3= SHS        10.0 pts\n 3= CHS        10.0 pts</pre>\n"
        .'<i>Last updated Mon 14 Dec, 16:05, Manila time.</i>',
    )->and($reply->keyboard[0][0])->toBe(['text' => 'BC', 'callback_data' => 'v1:department:BC']);
});

it('shows the overall score of a percentage edition', function (): void {
    $standings = BoardWorld::standings();
    $standings[0]['score_percent'] = 43.75;
    BoardWorld::publish(BoardWorld::edition(), ['scoring_method' => 'percentage', 'standings' => $standings]);

    expect(BoardWorld::ask('standings')->text)->toMatch('/ 1  BC +43.75 %/');
});

it('says there are no standings before the first release, and for a rehearsal edition', function (bool $rehearsal): void {
    if ($rehearsal) {
        BoardWorld::publish(BoardWorld::edition(rehearsal: true));
    }

    foreach (['standings', 'medals', 'department'] as $command) {
        expect(BoardWorld::ask($command)->text)->toBe(MessageFormatter::NO_BOARD);
    }

    expect(BoardWorld::ask('results')->text)->toBe('No released results yet.');

    foreach (['schedule', 'live', 'upcoming'] as $command) {
        expect(BoardWorld::ask($command)->text)->toBe(ScheduleCommand::NO_SCHEDULE);
    }
})->with(['nothing released' => false, 'only a rehearsal snapshot' => true]);

it('shows the curtain instead of standings, medals and teams while standings are hidden', function (string $mode): void {
    $standings = $mode === 'anonymous' ? array_map(static fn (array $row): array => [...$row, 'team' => null], BoardWorld::standings()) : [];
    BoardWorld::publish(BoardWorld::edition(), [
        'standings' => $standings,
        'curtain' => ['mode' => $mode, 'headline' => 'The big <reveal>', 'message' => null, 'reveal_at' => '2026-12-14T18:00:00+08:00'],
    ]);

    foreach (['standings', 'medals', 'department'] as $command) {
        $text = BoardWorld::ask($command, 'BC')->text;

        expect($text)->toBe("<b>Standings are hidden</b>\nThe big &lt;reveal&gt;\nReveal at Mon 14 Dec, 18:00, Manila time.")
            ->and($text)->not->toContain('27.0');
    }

    expect(BoardWorld::ask('results', 'basketball')->text)->toContain('1st  BC');
})->with(['curtain', 'anonymous']);

it('orders the medal table by gold, then silver, then bronze', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('medals')->text)->toContain("<pre>Team     G   S   B\nBC       2   1   0\nCEAT     1   2   1\nSHS      0   0   2\nCHS      0   0   0</pre>");
});

it('lists released results with one button per event', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    $reply = BoardWorld::ask('results');

    expect($reply->text)->toStartWith("<b>Released results</b> · NDDU Intramurals 2026\n• Basketball (Sports), Mon 14 Dec, 16:05")
        ->and($reply->keyboard[0][0])->toBe(['text' => 'Basketball', 'callback_data' => 'v1:results:17.0'])
        ->and($reply->keyboard[1][0])->toBe(['text' => 'Basketball (Women)', 'callback_data' => 'v1:results:17.2']);
});

it('shows one released result by exact name, by a unique part or by its button', function (string $argument): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('results', $argument)->text)->toBe(
        "<b>Chess</b> (Academics) <i>Corrected</i>\n1st  CEAT Engineering &lt;&amp; Tech&gt;\n2nd  BC Business College\n3rd  CHS Health Sciences\n<i>Released Mon 14 Dec, 11:00, Manila time.</i>",
    );
})->with(['exact name' => 'CHESS', 'part of the name' => 'che', 'button' => '17.1']);

it('prefers the exact name and offers buttons when a part matches several', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('results', 'basketball')->text)->toStartWith('<b>Basketball</b> (Sports)')
        ->and(BoardWorld::ask('results', 'basket')->text)->toStartWith('Several events match "basket". Pick one:')
        ->and(BoardWorld::ask('results', 'basket')->keyboard)->toHaveCount(1);
});

it('answers an unknown event and an expired button plainly, escaping what was typed', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('results', '<b>x</b>')->text)->toStartWith('No released result matches "&lt;b&gt;x&lt;/b&gt;". Pick one:')
        ->and(BoardWorld::ask('results', '16.0')->text)->toBe('This button expired. Send /results again.')
        ->and(BoardWorld::ask('results', '17.9')->text)->toBe('This button expired. Send /results again.');
});

it('shows a team by code or by a unique part of its name, with its placings', function (string $argument): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('department', $argument)->text)->toBe(
        "<b>SHS</b> Senior High\nTied 3rd of 4, 10.0 points\nMedals: 0 gold, 0 silver, 2 bronze. Events counted: 3.\n"
        ."• Basketball: 3rd\n• Basketball (Women): 1st\n<i>Last updated Mon 14 Dec, 16:05, Manila time.</i>",
    );
})->with(['code' => 'shs', 'name' => 'senior']);

it('offers team buttons when no team or an unknown team is asked for', function (): void {
    BoardWorld::publish(BoardWorld::edition());

    expect(BoardWorld::ask('department')->text)->toBe('Pick a team:')
        ->and(BoardWorld::ask('department', 'XYZ')->text)->toBe('No team matches "XYZ". Pick one:')
        ->and(BoardWorld::ask('department')->keyboard[0][0])->toBe(['text' => 'BC Business College', 'callback_data' => 'v1:department:BC']);
});

it('keeps every reply and every button inside the Telegram limits', function (): void {
    BoardWorld::publish(BoardWorld::edition(), ['recent' => array_fill(0, 20, [...BoardWorld::recent()[0], 'event' => str_repeat('Long event name ', 20)])]);

    foreach (['standings', 'medals', 'results', 'department'] as $command) {
        $reply = BoardWorld::ask($command);

        expect(strlen($reply->text))->toBeLessThanOrEqual(TelegramText::MAX_BYTES);

        foreach ($reply->keyboard as $row) {
            foreach ($row as $button) {
                expect(strlen(array_key_exists('callback_data', $button) ? $button['callback_data'] : ''))->toBeLessThanOrEqual(TelegramText::MAX_CALLBACK_BYTES);
            }
        }
    }
});
