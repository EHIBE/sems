<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Support\DisplayTime;
use App\Features\Telegram\DTOs\BoardData;
use App\Features\Telegram\DTOs\TelegramReply;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class MessageFormatter
{
    public const string NO_BOARD = 'No standings yet. Standings appear after the first verified result is released.';

    private const int MAX_LISTED_TEAMS = 4;

    public function __construct(private DisplayTime $time) {}

    public function alert(NotificationMessage $message): TelegramReply
    {
        $subject = $message->eventName ?? $message->editionName ?? 'SEMS';
        $category = $message->eventName !== null && $message->category !== null ? ' ('.$message->category.')' : '';
        $context = array_filter([$message->editionName, $this->time->clockTime($message->occurredAt, $this->time->now())], static fn (?string $part): bool => $part !== null && $part !== '');

        return TelegramText::reply(
            [
                '<b>['.TelegramText::escape(mb_strtoupper($message->status)).']</b> '.TelegramText::escape($subject.$category),
                TelegramText::escape($message->summary),
                TelegramText::escape(implode(', ', $context)),
            ],
            [[['text' => 'Open', 'url' => $message->url]]],
        );
    }

    public function hidden(BoardData $board): TelegramReply
    {
        $blocks = ['<b>Standings are hidden</b>', TelegramText::escape((string) $board->curtainHeadline)];

        if ($board->curtainMessage !== null) {
            $blocks[] = TelegramText::escape($board->curtainMessage);
        }

        if ($board->revealAt instanceof CarbonImmutable) {
            $blocks[] = 'Reveal at '.TelegramText::escape($this->moment($board->revealAt)).', Manila time.';
        }

        return TelegramText::reply($blocks);
    }

    public function session(PublicSessionData $session): string
    {
        $spansDays = $session->days !== null && str_contains($session->days, ' to ');
        $parts = [$session->eventName.' ('.$session->categoryName.($spansDays ? ', '.$session->days : '').')'];

        foreach ([$session->label, $session->venueName ?? 'Venue to be announced', $this->teams($session)] as $part) {
            if ($part !== null && $part !== '') {
                $parts[] = $part;
            }
        }

        return '<b>'.$this->clock($session->startsAt).'</b> '.TelegramText::escape(implode(' · ', $parts));
    }

    public function ordinal(int $rank): string
    {
        $suffix = match (true) {
            in_array($rank % 100, [11, 12, 13], true) => 'th',
            $rank % 10 === 1 => 'st',
            $rank % 10 === 2 => 'nd',
            $rank % 10 === 3 => 'rd',
            default => 'th',
        };

        return $rank.$suffix;
    }

    public function moment(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'D j M, H:i');
    }

    public function day(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'D j M');
    }

    public function clock(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'H:i');
    }

    public function updated(CarbonImmutable $moment): string
    {
        return '<i>Last updated '.TelegramText::escape($this->moment($moment)).', Manila time.</i>';
    }

    public function now(): CarbonImmutable
    {
        return $this->time->now();
    }

    public function localDate(CarbonImmutable $moment): string
    {
        return $this->time->format($moment, 'Y-m-d');
    }

    public function parseLocalDate(string $date): ?CarbonImmutable
    {
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $date) !== 1) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->time->timezone());
        } catch (Throwable) {
            return null;
        }

        return $parsed instanceof CarbonImmutable && $parsed->format('Y-m-d') === $date ? $parsed : null;
    }

    private function teams(PublicSessionData $session): string
    {
        if ($session->isScored && count($session->sides) === 2) {
            return implode(' vs ', array_map(static fn (array $side): string => $side['label'], $session->sides));
        }

        if (! $session->isScored || $session->teamCodes === []) {
            return '';
        }

        if ($session->isMatchup && count($session->teamCodes) === 2) {
            return implode(' vs ', $session->teamCodes);
        }

        if (count($session->teamCodes) <= self::MAX_LISTED_TEAMS) {
            return implode(', ', $session->teamCodes);
        }

        return count($session->teamCodes).' teams';
    }
}
