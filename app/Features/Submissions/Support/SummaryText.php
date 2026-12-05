<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Scoring\Enums\EntryStatus;
use Carbon\CarbonImmutable;

final readonly class SummaryText
{
    public const string DRAW = 'Draw';

    private const string TIME_FORMAT = 'H:i';

    private const string OVERTIME = 'OT';

    public function __construct(private string $timezone, private string $tabulatorLabel) {}

    public function build(SummaryInput $input): string
    {
        $matchup = $this->matchup($input);
        $body = $matchup === null ? $this->placeLines($input) : [$matchup, $this->winnerLine($input), $this->periods($input)];

        return implode("\n", array_values(array_filter([
            $this->headline($input),
            ...$body,
            $input->venue === null ? null : 'Venue: '.$input->venue,
            $this->status($input),
        ], static fn (?string $line): bool => $line !== null && $line !== '')));
    }

    /**
     * @return string|null Both sides with their scores, such as "BC (84) vs. CEAT (72)"; null when the result is not a match of two
     */
    public function matchup(SummaryInput $input): ?string
    {
        if (! $input->isMatch || count($input->lines) !== 2) {
            return null;
        }

        return implode(' vs. ', array_map(
            fn (SummaryLine $line, int $index): string => $this->sidePrefix($input, $index).$this->side($line),
            array_values($input->lines),
            [0, 1],
        ));
    }

    public function sidePrefix(SummaryInput $input, int $index): string
    {
        if (! $input->sideLabels->isNamed()) {
            return '';
        }

        return ($index === 0 ? $input->sideLabels->first() : $input->sideLabels->second()).' ';
    }

    /**
     * @return string|null The winner's code, self::DRAW for a draw, null when no side won
     */
    public function winner(SummaryInput $input): ?string
    {
        $winners = array_values(array_filter($input->lines, static fn (SummaryLine $line): bool => $line->status->isCompeting() && $line->rank === 1));

        return match (count($winners)) {
            0 => null,
            1 => $winners[0]->code,
            default => self::DRAW,
        };
    }

    /**
     * @return string|null Each period of the first side against the second, such as "Q1 20-18, Q2 15-22, OT 9-7"
     */
    public function periods(SummaryInput $input): ?string
    {
        [$first, $second] = array_pad(array_values($input->lines), 2, null);

        if (! $first instanceof SummaryLine || ! $second instanceof SummaryLine || $first->periods === null || $first->periods === []) {
            return null;
        }

        $parts = [];

        foreach ($first->periods as $index => $mine) {
            $parts[] = trim($this->periodName($input, $index).' '.$mine.'-'.($second->periods[$index] ?? '?'));
        }

        return implode(', ', $parts);
    }

    /**
     * @return list<array{place: string, line: SummaryLine}> Ranked entries best first, then the ones without a rank
     */
    public function places(SummaryInput $input): array
    {
        $places = [];

        foreach ($this->sorted($input->lines) as $line) {
            $places[] = ['place' => $this->isRanked($line) ? $this->placeName($input, (int) $line->rank) : '', 'line' => $line];
        }

        return $places;
    }

    /**
     * @param  array<int, SummaryLine>  $lines
     */
    public function ranks(array $lines): string
    {
        return implode(', ', array_map($this->describe(...), $this->sorted($lines)));
    }

    public function statusWord(EntryStatus $status): string
    {
        return match ($status) {
            EntryStatus::Competing => 'competing',
            EntryStatus::Forfeit => 'forfeit',
            EntryStatus::Disqualified => 'disqualified',
            EntryStatus::NoShow => 'no show',
        };
    }

    private function headline(SummaryInput $input): string
    {
        $scope = $input->scopeLabel === null ? '' : ' - '.$input->scopeLabel;

        return "[{$input->tag->label()}] {$input->eventName}{$scope} ({$input->categoryName})";
    }

    private function side(SummaryLine $line): string
    {
        if (! $line->status->isCompeting()) {
            return $line->code.' ('.$this->statusWord($line->status).')';
        }

        return $line->score === null ? $line->code : $line->code.' ('.$line->score.')';
    }

    private function winnerLine(SummaryInput $input): ?string
    {
        $winner = $this->winner($input);

        return match ($winner) {
            null => null,
            self::DRAW => self::DRAW,
            default => 'Winner: '.$winner,
        };
    }

    /**
     * @return list<string>
     */
    private function placeLines(SummaryInput $input): array
    {
        return array_map(function (array $place): string {
            $line = $place['line'];

            if ($place['place'] === '') {
                return $line->code.' ('.$this->statusWord($line->status).')';
            }

            return $place['place'].': '.$line->code.($line->score === null ? '' : ' ('.$line->score.')');
        }, $this->places($input));
    }

    private function placeName(SummaryInput $input, int $rank): string
    {
        if (! $input->isFinalRanking()) {
            return $this->ordinal($rank);
        }

        return $rank === 1 ? 'Champion' : $this->ordinal($rank - 1).' Runner Up';
    }

    private function ordinal(int $number): string
    {
        $suffix = match (true) {
            in_array($number % 100, [11, 12, 13], true) => 'th',
            $number % 10 === 1 => 'st',
            $number % 10 === 2 => 'nd',
            $number % 10 === 3 => 'rd',
            default => 'th',
        };

        return $number.$suffix;
    }

    private function periodName(SummaryInput $input, int $index): string
    {
        if ($input->regularPeriods > 0 && $index >= $input->regularPeriods) {
            $extra = $index - $input->regularPeriods + 1;

            return self::OVERTIME.($extra > 1 ? $extra : '');
        }

        if ($input->periodLabel === null || $input->periodLabel === '') {
            return '';
        }

        return mb_strtoupper(mb_substr($input->periodLabel, 0, 1)).($index + 1);
    }

    /**
     * @param  array<int, SummaryLine>  $lines
     * @return list<SummaryLine>
     */
    private function sorted(array $lines): array
    {
        $sorted = array_values($lines);

        usort($sorted, fn (SummaryLine $left, SummaryLine $right): int => $this->sortKey($left) <=> $this->sortKey($right));

        return $sorted;
    }

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private function sortKey(SummaryLine $line): array
    {
        return $this->isRanked($line) ? [0, (int) $line->rank, $line->code] : [1, 0, $line->code];
    }

    private function describe(SummaryLine $line): string
    {
        if ($this->isRanked($line)) {
            return (int) $line->rank.' '.$line->code;
        }

        return $line->code.' ('.$this->statusWord($line->status).')';
    }

    private function isRanked(SummaryLine $line): bool
    {
        return $line->status->isCompeting() && $line->rank !== null;
    }

    private function status(SummaryInput $input): string
    {
        return match ($input->tag) {
            SummaryTag::Submitted => $this->submitted($input->at),
            SummaryTag::UnderReview => 'Under review by '.$this->tabulatorLabel.'. Unverified, can change.',
            SummaryTag::Verified => $this->verified('Verified', $input),
            SummaryTag::Corrected => $this->verified('Corrected and verified', $input),
            SummaryTag::Rejected => 'Rejected by '.$this->tabulatorLabel.'. Sent back to the volunteer.',
        };
    }

    private function submitted(?CarbonImmutable $at): string
    {
        return ($at instanceof CarbonImmutable ? 'Submitted at '.$this->time($at).'. ' : 'Submitted. ').'Unverified, can change.';
    }

    private function verified(string $verb, SummaryInput $input): string
    {
        $decision = $input->at instanceof CarbonImmutable ? "{$verb} by {$this->tabulatorLabel} at {$this->time($input->at)}." : "{$verb} by {$this->tabulatorLabel}.";

        if ($input->withheld) {
            return "{$decision} Not for publication.";
        }

        if (! $input->releaseAt instanceof CarbonImmutable) {
            return $decision;
        }

        return "{$decision} Public release at {$this->time($input->releaseAt)}.";
    }

    private function time(CarbonImmutable $moment): string
    {
        return $moment->setTimezone($this->timezone)->format(self::TIME_FORMAT);
    }
}
