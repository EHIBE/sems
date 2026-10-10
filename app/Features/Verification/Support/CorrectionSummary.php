<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;

final readonly class CorrectionSummary
{
    public const int MAXIMUM_LINES = 10;

    public function __construct(private EventCatalog $events) {}

    /**
     * @param  array<int, ResultEntryData>  $before
     * @param  array<int, ResultEntryData>  $after
     * @return list<string> One line per changed entry, at most MAXIMUM_LINES, then "and N more". Department codes only, never a person
     */
    public function lines(int $eventId, array $before, array $after): array
    {
        $codes = $this->codes($eventId);
        $previous = [];

        foreach ($before as $entry) {
            $previous[$entry->eventEntryId] = $entry;
        }

        $changed = $after;
        usort($changed, static fn (ResultEntryData $left, ResultEntryData $right): int => $left->eventEntryId <=> $right->eventEntryId);

        $lines = [];

        foreach ($changed as $entry) {
            $old = $previous[$entry->eventEntryId] ?? null;
            $change = $old instanceof ResultEntryData ? $this->change($old, $entry) : null;

            if ($change !== null) {
                $lines[] = ($codes[$entry->eventEntryId] ?? 'Entry #'.$entry->eventEntryId).': '.$change;
            }
        }

        if (count($lines) <= self::MAXIMUM_LINES) {
            return $lines;
        }

        $rest = count($lines) - self::MAXIMUM_LINES;

        return [...array_slice($lines, 0, self::MAXIMUM_LINES), "and {$rest} more"];
    }

    private function change(ResultEntryData $old, ResultEntryData $new): ?string
    {
        if ($old->status !== $new->status) {
            return $this->statusChange($new);
        }

        $parts = [];

        if ($old->rank !== $new->rank) {
            $parts[] = 'rank '.($old->rank ?? '-').' -> '.($new->rank ?? '-');
        }

        if ($old->rawScoreThousandths !== $new->rawScoreThousandths) {
            $parts[] = 'score '.ScoreText::fromThousandths($old->rawScoreThousandths).' -> '.ScoreText::fromThousandths($new->rawScoreThousandths);
        }

        return $parts === [] ? null : implode(', ', $parts);
    }

    private function statusChange(ResultEntryData $new): string
    {
        return match ($new->status) {
            EntryStatus::Forfeit => 'marked forfeit',
            EntryStatus::Disqualified => 'marked disqualified',
            EntryStatus::NoShow => 'marked no show',
            EntryStatus::Competing => 'competing again at rank '.($new->rank ?? '-'),
        };
    }

    /**
     * @return array<int, string>
     */
    private function codes(int $eventId): array
    {
        $codes = [];

        foreach ($this->events->entries($eventId) as $entry) {
            $codes[$entry->id] = $this->codeOf($entry);
        }

        return $codes;
    }

    private function codeOf(EntryData $entry): string
    {
        return $entry->label === null ? $entry->departmentCode : $entry->departmentCode.' ('.$entry->label.')';
    }
}
