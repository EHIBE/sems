<?php

declare(strict_types=1);

namespace App\Features\Verification\Filament\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Support\Labels;
use App\Features\Verification\Support\ScoreText;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

final class EntryFormData
{
    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return list<array{event_entry_id: int, status: string, rank: int|null, raw_score: string|null}>
     */
    public static function rows(array $entries): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $rows[] = [
                'event_entry_id' => $entry->eventEntryId,
                'status' => $entry->status->value,
                'rank' => $entry->rank,
                'raw_score' => $entry->rawScoreThousandths === null ? null : ScoreText::fromThousandths($entry->rawScoreThousandths),
            ];
        }

        return $rows;
    }

    /**
     * @return list<ResultEntryData>
     */
    public static function entries(mixed $rows): array
    {
        $entries = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            $entries[] = self::entry($row);
        }

        return $entries;
    }

    /**
     * @param  array<int, string>  $labels  Label of each entry of the event, keyed by event entry id
     */
    public static function repeater(array $labels): Repeater
    {
        return Repeater::make('entries')
            ->label('Entries')
            ->schema([
                Hidden::make('event_entry_id')->required(),
                Select::make('status')
                    ->label('Status')
                    ->options(self::statusOptions())
                    ->native(false)
                    ->required(),
                TextInput::make('rank')
                    ->label('Rank')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(1000),
                TextInput::make('raw_score')
                    ->label('Raw score')
                    ->regex('/^\d{1,5}(\.\d{1,3})?$/')
                    ->maxLength(9),
            ])
            ->columns(3)
            ->itemLabel(fn (mixed $state): ?string => self::itemLabel($state, $labels))
            ->addable(false)
            ->deletable(false)
            ->reorderable(false)
            ->required();
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        $options = [];

        foreach (EntryStatus::cases() as $status) {
            $options[$status->value] = Labels::entryStatus($status);
        }

        return $options;
    }

    private static function entry(mixed $row): ResultEntryData
    {
        if (! is_array($row)) {
            throw InvalidDecisionException::forField('entries', 'Every entry needs a status.');
        }

        $entryId = $row['event_entry_id'] ?? null;
        $statusValue = $row['status'] ?? null;
        $status = is_string($statusValue) ? EntryStatus::tryFrom($statusValue) : null;

        if (! is_numeric($entryId) || ! $status instanceof EntryStatus) {
            throw InvalidDecisionException::forField('entries', 'Every entry needs a status.');
        }

        $rank = $row['rank'] ?? null;

        return new ResultEntryData(
            (int) $entryId,
            $status,
            is_numeric($rank) ? (int) $rank : null,
            self::score($row['raw_score'] ?? null),
        );
    }

    private static function score(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        $text = is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
        $thousandths = ScoreText::toThousandths($text);

        if ($thousandths === null) {
            throw InvalidDecisionException::forField('entries', 'A raw score needs digits with up to three decimals.');
        }

        return $thousandths;
    }

    /**
     * @param  array<int, string>  $labels
     */
    private static function itemLabel(mixed $state, array $labels): ?string
    {
        $entryId = is_array($state) ? ($state['event_entry_id'] ?? null) : null;

        return is_numeric($entryId) ? ($labels[(int) $entryId] ?? 'Entry #'.(int) $entryId) : null;
    }
}
