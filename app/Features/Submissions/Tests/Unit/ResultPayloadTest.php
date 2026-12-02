<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\Api\Requests\ResultPayload;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Exceptions\InvalidResultException;
use App\Features\Submissions\Tests\Support\Problems;
use Tests\Support\Thrown;

it('reads the raw score of every entry in thousandths and keeps a missing score empty', function (): void {
    $entries = ResultPayload::entries([
        ['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'raw_score' => 78],
        ['event_entry_id' => 2, 'status' => 'competing', 'rank' => 2, 'raw_score' => '71.5'],
        ['event_entry_id' => 3, 'status' => 'competing', 'rank' => 3, 'raw_score' => 0.125],
        ['event_entry_id' => 4, 'status' => 'competing', 'rank' => 4, 'raw_score' => null],
        ['event_entry_id' => 5, 'status' => 'forfeit', 'rank' => null],
    ]);

    expect(array_map(static fn (ResultEntryData $entry): ?int => $entry->rawScoreThousandths, $entries))->toBe([78000, 71500, 125, null, null])
        ->and($entries[4]->status)->toBe(EntryStatus::Forfeit);
});

it('refuses a raw score it cannot read instead of storing it as zero', function (mixed $score): void {
    $exception = Thrown::by(
        static fn (): array => ResultPayload::entries([
            ['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'raw_score' => 10],
            ['event_entry_id' => 2, 'status' => 'competing', 'rank' => 2, 'raw_score' => $score],
        ]),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['entries.1.raw_score']);
})->with([
    'leading dot' => ['.5'],
    'leading plus' => ['+5'],
    'trailing dot' => ['5.'],
    'negative' => ['-1'],
    'four decimals' => ['1.2345'],
    'text' => ['abc'],
    'boolean' => [true],
    'list' => [[1]],
]);

it('reads the period scores of every entry and keeps them empty when none are sent', function (): void {
    $entries = ResultPayload::entries([
        ['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'raw_score' => 2, 'period_scores' => [25, '25']],
        ['event_entry_id' => 2, 'status' => 'competing', 'rank' => 2, 'raw_score' => 0, 'period_scores' => []],
        ['event_entry_id' => 3, 'status' => 'competing', 'rank' => 3],
    ]);

    expect(array_map(static fn (ResultEntryData $entry): ?array => $entry->periodScores, $entries))->toBe([[25, 25], null, null]);
});

it('refuses period scores it cannot read', function (mixed $periods): void {
    $exception = Thrown::by(
        static fn (): array => ResultPayload::entries([['event_entry_id' => 1, 'status' => 'competing', 'rank' => 1, 'period_scores' => $periods]]),
        InvalidResultException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['entries.0.period_scores']);
})->with([
    'a decimal' => [[25.5]],
    'a negative number' => [['-1']],
    'text' => [['abc']],
    'not a list' => [['first' => 25]],
    'eleven periods' => [array_fill(0, 11, 1)],
    'a single number' => [25],
]);
