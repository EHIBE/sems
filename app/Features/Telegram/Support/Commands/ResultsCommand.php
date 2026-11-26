<?php

declare(strict_types=1);

namespace App\Features\Telegram\Support\Commands;

use App\Features\Telegram\Contracts\BotCommand;
use App\Features\Telegram\DTOs\BoardData;
use App\Features\Telegram\DTOs\BoardResult;
use App\Features\Telegram\DTOs\BotRequest;
use App\Features\Telegram\DTOs\TelegramReply;
use App\Features\Telegram\Support\MessageFormatter;
use App\Features\Telegram\Support\PublicBoard;
use App\Features\Telegram\Support\TelegramText;

final readonly class ResultsCommand implements BotCommand
{
    private const string PICK_PATTERN = '/\A(\d{1,9})\.(\d{1,3})\z/';

    public function __construct(
        private PublicBoard $board,
        private MessageFormatter $formatter,
    ) {}

    public function name(): string
    {
        return 'results';
    }

    public function description(): string
    {
        return 'Released results, or one event: /results basketball';
    }

    public function handle(BotRequest $request): TelegramReply
    {
        $board = $this->board->current();

        if (! $board instanceof BoardData || $board->recent === []) {
            return TelegramText::reply(['No released results yet.']);
        }

        if ($request->argument === '') {
            return $this->menu($board, TelegramText::bold('Released results').' · '.TelegramText::escape($board->editionName), $board->recent);
        }

        if (preg_match(self::PICK_PATTERN, $request->argument, $pick) === 1) {
            $result = (int) $pick[1] === $board->version ? ($board->recent[(int) $pick[2]] ?? null) : null;

            return $result instanceof BoardResult ? $this->detail($board, $result) : TelegramText::reply(['This button expired. Send /results again.']);
        }

        $matches = $this->matching($board->recent, $request->argument);

        if (count($matches) === 1) {
            return $this->detail($board, array_values($matches)[0]);
        }

        $quoted = '"'.TelegramText::escape($request->argument).'"';

        if ($matches === []) {
            return $this->menu($board, 'No released result matches '.$quoted.'. Pick one:', $board->recent);
        }

        return $this->menu($board, 'Several events match '.$quoted.'. Pick one:', $matches);
    }

    /**
     * @param  array<int, BoardResult>  $results
     * @return array<int, BoardResult>
     */
    private function matching(array $results, string $search): array
    {
        $needle = mb_strtolower($search);
        $exact = array_filter($results, static fn (BoardResult $result): bool => mb_strtolower($result->event) === $needle);

        if ($exact !== []) {
            return array_slice($exact, 0, 1, true);
        }

        return array_filter($results, static fn (BoardResult $result): bool => str_contains(mb_strtolower($result->event), $needle));
    }

    /**
     * @param  array<int, BoardResult>  $results
     */
    private function menu(BoardData $board, string $title, array $results): TelegramReply
    {
        $lines = [$title];
        $buttons = [];

        foreach ($results as $index => $result) {
            $lines[] = '• '.TelegramText::escape($result->event.' ('.$result->category.'), '.$this->formatter->moment($result->releasedAt));
            $buttons[] = TelegramText::button($result->event, $this->name(), $board->version.'.'.$index);
        }

        return TelegramText::reply($lines, TelegramText::rows($buttons));
    }

    private function detail(BoardData $board, BoardResult $result): TelegramReply
    {
        $lines = [TelegramText::bold($result->event).' '.TelegramText::escape('('.$result->category.')').($result->isCorrected ? ' <i>Corrected</i>' : '')];

        foreach ($result->ranks as $rank) {
            $name = $board->teamName($rank['code']);
            $lines[] = TelegramText::escape($this->formatter->ordinal($rank['rank']).'  '.$rank['code'].($name === '' ? '' : ' '.$name));
        }

        $lines[] = '<i>Released '.TelegramText::escape($this->formatter->moment($result->releasedAt)).', Manila time.</i>';

        return TelegramText::reply($lines, [[TelegramText::button('All results', $this->name())]]);
    }
}
