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

final readonly class MedalsCommand implements BotCommand
{
    public function __construct(
        private PublicBoard $board,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'medals';
    }

    public function description(): string
    {
        return 'Medal table';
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

        $standings = $board->standings;
        usort($standings, static fn (BoardStanding $left, BoardStanding $right): int => [$right->gold, $right->silver, $right->bronze, $left->code] <=> [$left->gold, $left->silver, $left->bronze, $right->code]);

        $rows = [sprintf('%-6s %3s %3s %3s', 'Team', 'G', 'S', 'B')];

        foreach ($standings as $standing) {
            $rows[] = sprintf('%-6s %3d %3d %3d', $standing->code, $standing->gold, $standing->silver, $standing->bronze);
        }

        return TelegramText::reply([
            TelegramText::bold('Medals').' · '.TelegramText::escape($board->editionName),
            TelegramText::preformatted(implode("\n", $rows)),
            $this->formatter->updated($board->generatedAt),
        ]);
    }
}
