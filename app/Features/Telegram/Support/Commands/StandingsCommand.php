<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BoardData;
use App\Features\Telegram\DTOs\BoardStanding;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\PublicBoard;
use App\Features\Telegram\Support\TelegramText;

final readonly class StandingsCommand implements BotCommand
{
    public function __construct(
        private PublicBoard $board,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'standings';
    }

    public function description(): string
    {
        return 'Overall standings';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $board = $this->board->current();

        if (! $board instanceof BoardData) {
            return TelegramText::reply([TelegramText::escape(MessageFormatter::NO_BOARD)]);
        }

        if ($board->isHidden()) {
            return $this->formatter->hidden($board);
        }

        $rows = array_map($this->row(...), $board->standings);
        $buttons = array_map(static fn (BoardStanding $standing): array => TelegramText::button($standing->code, 'department', $standing->code), $board->standings);

        return TelegramText::reply(
            [
                TelegramText::bold('Standings').' · '.TelegramText::escape($board->editionName.($board->isFinal ? ' · Final' : '')),
                TelegramText::preformatted(implode("\n", $rows)),
                $this->formatter->updated($board->generatedAt),
            ],
            TelegramText::rows($buttons, 3),
        );
    }

    private function row(BoardStanding $standing): string
    {
        $score = $standing->scorePercent === null
            ? number_format($standing->points, 1).' pts'
            : number_format($standing->scorePercent, 2).' %';

        return sprintf('%2d%s %-6s %12s', $standing->rank, $standing->isTied ? '=' : ' ', $standing->code, $score);
    }
}
