<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Scoring\Enums\EntryStatus;
use Carbon\CarbonImmutable;

final readonly class SummaryText
{
    private const string TIME_FORMAT = 'H:i';

    public function __construct(private string $timezone, private string $tabulatorLabel) {}

    public function build(SummaryInput $input): string
    {
        return implode("\n", [
            $this->headline($input),
            $this->ranks($input->lines),
            $this->status($input),
        ]);
    }

    private function headline(SummaryInput $input): string
    {
        $scope = $input->scopeLabel === null ? '' : ' - '.$input->scopeLabel;

        return "[{$input->tag->label()}] {$input->eventName}{$scope} ({$input->categoryName})";
    }

    /**
     * @param  array<int, SummaryLine>  $lines
     */
    public function ranks(array $lines): string
    {
        $sorted = array_values($lines);

        usort($sorted, fn (SummaryLine $left, SummaryLine $right): int => $this->sortKey($left) <=> $this->sortKey($right));

        return implode(', ', array_map($this->describe(...), $sorted));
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

    private function statusWord(EntryStatus $status): string
    {
        return match ($status) {
            EntryStatus::Competing => 'competing',
            EntryStatus::Forfeit => 'forfeit',
            EntryStatus::Disqualified => 'disqualified',
            EntryStatus::NoShow => 'no show',
        };
    }
}
