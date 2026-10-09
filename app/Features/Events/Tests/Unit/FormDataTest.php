<?php

declare(strict_types=1);

use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\InvalidPointsTableException;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function eventForm(array $overrides = []): array
{
    return [...[
        'category_id' => 3,
        'name' => 'Basketball',
        'scoring_format' => 'rank_points',
        'is_scored' => true,
        'is_judged' => false,
        'tie_policy' => 'average',
        'forfeit_policy' => 'close_gap',
        'round_rule' => 'none',
        'release_delay_override' => null,
    ], ...$overrides];
}

it('reads an event form into typed values', function (): void {
    $data = SaveEventData::fromForm(eventForm(['scoring_format' => 'rubric', 'is_judged' => true, 'tie_policy' => 'share_lower', 'forfeit_policy' => 'keep_rank', 'round_rule' => 'weighted_rounds', 'release_delay_override' => '45']), null, 7);

    expect($data->id)->toBeNull()
        ->and($data->editionId)->toBe(7)
        ->and($data->categoryId)->toBe(3)
        ->and($data->name)->toBe('Basketball')
        ->and($data->scoringFormat)->toBe(ScoringFormat::Rubric)
        ->and($data->isScored)->toBeTrue()
        ->and($data->isJudged)->toBeTrue()
        ->and($data->tiePolicy)->toBe(TiePolicy::ShareLower)
        ->and($data->forfeitPolicy)->toBe(ForfeitPolicy::KeepRank)
        ->and($data->roundRule)->toBe(RoundRule::WeightedRounds)
        ->and($data->releaseDelayOverride)->toBe(45);
});

it('reads a missing or empty release delay and category as no value', function (): void {
    $data = SaveEventData::fromForm(eventForm(['release_delay_override' => '', 'category_id' => null]), 5);

    expect($data->id)->toBe(5)
        ->and($data->editionId)->toBeNull()
        ->and($data->releaseDelayOverride)->toBeNull()
        ->and($data->categoryId)->toBe(0);
});

it('refuses an unknown policy or format with a field error', function (string $field): void {
    $attempt = fn (): SaveEventData => SaveEventData::fromForm(eventForm([$field => 'nonsense']));

    expect($attempt)->toThrow(EventValidationException::class);
})->with(['scoring_format', 'tie_policy', 'forfeit_policy', 'round_rule']);

it('reads a session form and normalizes the moments to UTC', function (): void {
    $data = SaveSessionData::fromForm([
        'venue_id' => '4',
        'starts_at' => '2026-12-14 06:00:00',
        'ends_at' => '2026-12-14 08:00:00',
        'label' => '  Round 1 ',
        'day_number' => ' 0.5 ',
    ], 9, 2);

    expect($data->id)->toBe(2)
        ->and($data->eventId)->toBe(9)
        ->and($data->venueId)->toBe(4)
        ->and($data->startsAt->format('Y-m-d H:i:s'))->toBe('2026-12-14 06:00:00')
        ->and($data->startsAt->getTimezone()->getName())->toBe('UTC')
        ->and($data->endsAt?->format('H:i'))->toBe('08:00')
        ->and($data->label)->toBe('Round 1')
        ->and($data->dayNumber)->toBe('0.5');
});

it('reads empty optional session fields as null', function (): void {
    $data = SaveSessionData::fromForm(['venue_id' => null, 'starts_at' => '2026-12-14 06:00:00', 'ends_at' => '', 'label' => '', 'day_number' => ''], 9);

    expect($data->venueId)->toBeNull()
        ->and($data->endsAt)->toBeNull()
        ->and($data->label)->toBeNull()
        ->and($data->dayNumber)->toBeNull();
});

it('refuses a session form without a start or with an unreadable date', function (array $form, string $field): void {
    /** @var array<string, mixed> $input */
    $input = $form;

    $attempt = fn (): SaveSessionData => SaveSessionData::fromForm($input, 1);

    expect($attempt)->toThrow(EventValidationException::class);

    try {
        $attempt();
    } catch (EventValidationException $eventValidationException) {
        expect($eventValidationException->problemExtensions())->toHaveKey('errors.'.$field);
    }
})->with([
    'no start' => [['starts_at' => null], 'starts_at'],
    'blank start' => [['starts_at' => '  '], 'starts_at'],
    'unreadable start' => [['starts_at' => 'not a date'], 'starts_at'],
    'unreadable end' => [['starts_at' => '2026-12-14 06:00:00', 'ends_at' => '31st of never'], 'ends_at'],
]);

it('reads entry rows and skips rows without a department', function (): void {
    $data = SaveEntriesData::fromForm(5, [
        'a' => ['department_id' => '2', 'label' => 'Men'],
        'b' => ['department_id' => 3, 'label' => null],
        'c' => ['department_id' => null, 'label' => 'Lost'],
        'd' => 'not a row',
    ]);

    expect($data->eventId)->toBe(5)
        ->and($data->entries)->toHaveCount(2)
        ->and($data->entries[0]->departmentId)->toBe(2)
        ->and($data->entries[0]->label)->toBe('Men')
        ->and($data->entries[1]->departmentId)->toBe(3)
        ->and($data->entries[1]->label)->toBeNull();
});

it('reads volunteer rows and skips rows without a user', function (): void {
    $data = AssignVolunteersData::fromForm(5, [
        ['user_id' => '8', 'is_primary' => true],
        ['user_id' => 9],
        ['user_id' => null, 'is_primary' => true],
    ]);

    expect($data->eventId)->toBe(5)
        ->and($data->volunteers)->toHaveCount(2)
        ->and($data->volunteers[0]->userId)->toBe(8)
        ->and($data->volunteers[0]->isPrimary)->toBeTrue()
        ->and($data->volunteers[1]->userId)->toBe(9)
        ->and($data->volunteers[1]->isPrimary)->toBeFalse();
});

it('reads points rows into integer tenths', function (): void {
    $data = SavePointsTableData::fromForm(5, [
        ['rank' => '1', 'points' => '10'],
        ['rank' => 2, 'points' => 7.5],
        ['rank' => 3, 'points' => 5],
    ]);

    expect($data->eventId)->toBe(5)
        ->and(array_map(fn (PointsRowData $row): array => [$row->rank, $row->tenths], $data->rows))->toBe([[1, 100], [2, 75], [3, 50]]);
});

it('refuses points rows that cannot be read', function (array $row, string $message): void {
    expect(fn (): SavePointsTableData => SavePointsTableData::fromForm(5, [$row]))->toThrow(InvalidPointsTableException::class, $message);
})->with([
    'a rank that is not a number' => [['rank' => 'first', 'points' => '10'], 'Ranks must be contiguous from 1.'],
    'a missing rank' => [['points' => '10'], 'Ranks must be contiguous from 1.'],
    'points with two decimals' => [['rank' => 1, 'points' => '5.55'], 'Points must be numbers from 0 with at most one decimal place.'],
    'negative points' => [['rank' => 1, 'points' => '-5'], 'Points must be numbers from 0 with at most one decimal place.'],
    'missing points' => [['rank' => 1], 'Points must be numbers from 0 with at most one decimal place.'],
    'points that are not text or numbers' => [['rank' => 1, 'points' => ['5']], 'Points must be numbers from 0 with at most one decimal place.'],
]);
