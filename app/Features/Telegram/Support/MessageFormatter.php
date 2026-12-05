<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support;

use App\Features\Events\DTOs\PublicSessionData;
use App\Features\Notifications\DTOs\NotificationMessage;
use App\Features\Notifications\Support\DisplayTime;
use App\Features\Submissions\Support\SummaryInput;
use App\Features\Submissions\Support\SummaryLine;
use App\Features\Submissions\Support\SummaryText;
use App\Features\Telegram\DTOs\BoardData;
use App\Features\Telegram\DTOs\TelegramReply;
use Carbon\CarbonImmutable;
use Throwable;

final readonly class MessageFormatter
{
    public const string NO_BOARD = 'No standings yet. Standings appear after the first verified result is released.';

    private const int MAX_LISTED_TEAMS = 4;

    private const string FINAL_RANKING = 'Final ranking';

    private const float GREY_CHROMA = 0.15;

    private SummaryText $text;

    public function __construct(private DisplayTime $time)
    {
        $this->text = new SummaryText($time->timezone(), '');
    }

    public function alert(NotificationMessage $message, ?SummaryInput $result = null): TelegramReply
    {
        $open = [[['text' => 'Open', 'url' => $message->url]]];

        if ($result instanceof SummaryInput) {
            return TelegramText::reply($message->type->carriesResult() ? $this->resultBlocks($message, $result) : [$this->compact($message, $result)], $open);
        }

        $subject = $message->eventName ?? $message->editionName ?? 'SEMS';
        $category = $message->eventName !== null && $message->category !== null ? ' ('.$message->category.')' : '';
        $context = array_filter([$message->editionName, $this->time->clockTime($message->occurredAt, $this->time->now())], static fn (?string $part): bool => $part !== null && $part !== '');

        return TelegramText::reply(
            [
                '<b>['.TelegramText::escape(mb_strtoupper($message->status)).']</b> '.TelegramText::escape($subject.$category),
                TelegramText::escape($message->summary),
                TelegramText::escape(implode(', ', $context)),
            ],
            $open,
        );
    }

    /**
     * @return list<string>
     */
    private function resultBlocks(NotificationMessage $message, SummaryInput $result): array
    {
        $title = mb_strtoupper($result->eventName).($result->isFinalRanking() ? ' FINAL RESULTS' : '');
        $blocks = [
            $this->statusTag($message),
            '🎯 '.TelegramText::bold(mb_strtoupper($result->categoryName).' EVENTS'),
            TelegramText::bold($title),
        ];

        if ($result->scopeLabel !== null) {
            $blocks[] = TelegramText::escape($result->scopeLabel);
        }

        $blocks[] = '';
        $matchup = $this->text->matchup($result);

        return [...$blocks, ...($matchup === null ? $this->placeBlocks($result) : $this->matchBlocks($result))];
    }

    /**
     * @return list<string>
     */
    private function matchBlocks(SummaryInput $result): array
    {
        [$first, $second] = array_values($result->lines);
        $firstName = $this->text->sidePrefix($result, 0).$this->sideName($first);
        $board = [$firstName.' vs. '.$this->text->sidePrefix($result, 1).$this->sideName($second)];

        if ($first->score !== null && $second->score !== null) {
            $board[] = str_pad($first->score, mb_strlen($firstName) + 5 + mb_strlen($this->text->sidePrefix($result, 1))).$second->score;
        }

        $blocks = [TelegramText::preformatted(implode("\n", $board))];
        $winner = $this->text->winner($result);

        if ($winner === SummaryText::DRAW) {
            $blocks[] = TelegramText::bold(SummaryText::DRAW);
        } elseif ($winner !== null) {
            $blocks[] = 'Winner: '.TelegramText::bold($winner).$this->heartOf($result, $winner);
        }

        $periods = $this->text->periods($result);

        return $periods === null ? $blocks : [...$blocks, TelegramText::escape($periods)];
    }

    /**
     * @return list<string>
     */
    private function placeBlocks(SummaryInput $result): array
    {
        $blocks = [];

        foreach ($this->text->places($result) as ['place' => $place, 'line' => $line]) {
            if ($place === '') {
                $blocks[] = TelegramText::escape($this->sideName($line));

                continue;
            }

            $score = $line->score === null ? '' : ' ('.TelegramText::escape($line->score).')';
            $blocks[] = TelegramText::escape($place).': '.TelegramText::bold($line->code).$this->heart($line->color).$score;
        }

        return $blocks;
    }

    private function compact(NotificationMessage $message, SummaryInput $result): string
    {
        return $this->statusTag($message).' '.TelegramText::escape($result->eventName.' · '.($result->scopeLabel ?? self::FINAL_RANKING));
    }

    private function statusTag(NotificationMessage $message): string
    {
        return '<b>['.TelegramText::escape(mb_strtoupper($message->status)).']</b>';
    }

    private function sideName(SummaryLine $line): string
    {
        return $line->status->isCompeting() ? $line->code : $line->code.' ('.$this->text->statusWord($line->status).')';
    }

    private function heartOf(SummaryInput $result, string $code): string
    {
        foreach ($result->lines as $line) {
            if ($line->code === $code) {
                return $this->heart($line->color);
            }
        }

        return '';
    }

    private function heart(?string $hex): string
    {
        if ($hex === null || preg_match('/\A#?([0-9a-f]{6})\z/i', $hex, $match) !== 1) {
            return '';
        }

        [$red, $green, $blue] = array_map(static fn (string $pair): float => hexdec($pair) / 255, str_split($match[1], 2));
        $max = max($red, $green, $blue);
        $chroma = $max - min($red, $green, $blue);

        if ($chroma < self::GREY_CHROMA) {
            return $max > 0.5 ? ' 🤍' : ' 🖤';
        }

        $hue = match ($max) {
            $red => 60 * fmod(($green - $blue) / $chroma + 6, 6),
            $green => 60 * (($blue - $red) / $chroma + 2),
            default => 60 * (($red - $green) / $chroma + 4),
        };

        return ' '.match (true) {
            $hue < 15 || $hue >= 330 => '❤️',
            $hue < 45 => $max < 0.5 ? '🤎' : '🧡',
            $hue < 70 => '💛',
            $hue < 170 => '💚',
            $hue < 260 => '💙',
            default => '💜',
        };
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
