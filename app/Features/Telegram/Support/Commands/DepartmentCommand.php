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

final readonly class DepartmentCommand implements BotCommand
{
    public function __construct(
        private PublicBoard $board,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'department';
    }

    public function description(): string
    {
        return 'A team standing and results: /department BC';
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

        $team = $this->find($board->standings, $request->argument);

        if ($team instanceof BoardStanding) {
            return $this->detail($board, $team);
        }

        $title = $request->argument === '' ? 'Pick a team:' : 'No team matches "'.TelegramText::escape($request->argument).'". Pick one:';
        $buttons = array_map(fn (BoardStanding $standing): array => TelegramText::button($standing->code.' '.$standing->name, $this->name(), $standing->code), $board->standings);

        return TelegramText::reply([$title], TelegramText::rows($buttons));
    }

    /**
     * @param  list<BoardStanding>  $standings
     */
    private function find(array $standings, string $search): ?BoardStanding
    {
        if ($search === '') {
            return null;
        }

        $needle = mb_strtolower($search);
        $byName = array_values(array_filter($standings, static fn (BoardStanding $standing): bool => str_contains(mb_strtolower($standing->name), $needle)));

        foreach ($standings as $standing) {
            if (mb_strtolower($standing->code) === $needle) {
                return $standing;
            }
        }

        return count($byName) === 1 ? $byName[0] : null;
    }

    private function detail(BoardData $board, BoardStanding $team): TelegramReply
    {
        $score = $team->scorePercent === null ? number_format($team->points, 1).' points' : number_format($team->scorePercent, 2).' % ('.number_format($team->points, 1).' points)';
        $lines = [
            TelegramText::bold($team->code).' '.TelegramText::escape($team->name),
            TelegramText::escape(($team->isTied ? 'Tied ' : '').$this->formatter->ordinal($team->rank).' of '.count($board->standings).', '.$score),
            TelegramText::escape(sprintf('Medals: %d gold, %d silver, %d bronze. Events counted: %d.', $team->gold, $team->silver, $team->bronze, $team->eventsCounted)),
        ];

        foreach ($board->recent as $result) {
            foreach ($result->ranks as $rank) {
                if ($rank['code'] === $team->code) {
                    $lines[] = '• '.TelegramText::escape($result->event.': '.$this->formatter->ordinal($rank['rank']));
                }
            }
        }

        $lines[] = $this->formatter->updated($board->generatedAt);

        return TelegramText::reply($lines);
    }
}
