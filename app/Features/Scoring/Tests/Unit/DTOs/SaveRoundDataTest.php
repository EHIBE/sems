<?php

declare(strict_types=1);

use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Tests\Support\FormCase;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

dataset('scoring invalid round forms', function (): array {
    $valid = ['event_id' => 7, 'name' => 'Final', 'sequence' => 1, 'kind' => 'informational'];

    return [
        'no event' => [new FormCase(array_diff_key($valid, ['event_id' => 0]), 'event_id')],
        'an event that is not a number' => [new FormCase([...$valid, 'event_id' => 'seven'], 'event_id')],
        'an event sent as a boolean' => [new FormCase([...$valid, 'event_id' => true], 'event_id')],
        'an event sent as a decimal' => [new FormCase([...$valid, 'event_id' => '7.5'], 'event_id')],
        'no name' => [new FormCase(array_diff_key($valid, ['name' => 0]), 'name')],
        'a name that is not text' => [new FormCase([...$valid, 'name' => ['Final']], 'name')],
        'no sequence' => [new FormCase(array_diff_key($valid, ['sequence' => 0]), 'sequence')],
        'a sequence that is not a number' => [new FormCase([...$valid, 'sequence' => 'first'], 'sequence')],
        'no kind' => [new FormCase(array_diff_key($valid, ['kind' => 0]), 'kind')],
        'a kind that does not exist' => [new FormCase([...$valid, 'kind' => 'knockout'], 'kind')],
        'a performance order that is not a list' => [new FormCase([...$valid, 'entry_order' => 'all'], 'entry_order')],
        'a performance order with an entry that is not a number' => [new FormCase([...$valid, 'entry_order' => [1, 'two']], 'entry_order')],
        'a performance order with a nested list' => [new FormCase([...$valid, 'entry_order' => [[1]]], 'entry_order')],
    ];
});

it('builds the data from the form state', function (): void {
    $data = SaveRoundData::fromForm([
        'event_id' => '7',
        'name' => '  Heat 1  ',
        'sequence' => 2,
        'kind' => 'judged',
        'entry_order' => ['13', 11, '12'],
    ]);

    expect($data->id)->toBeNull()
        ->and($data->eventId)->toBe(7)
        ->and($data->name)->toBe('Heat 1')
        ->and($data->sequence)->toBe(2)
        ->and($data->kind)->toBe(RoundKind::Judged)
        ->and($data->entryOrder)->toBe([13, 11, 12]);
});

it('carries the id of the round being edited', function (): void {
    $data = SaveRoundData::fromForm(['event_id' => 7, 'name' => 'Final', 'sequence' => 1, 'kind' => 'informational'], 42);

    expect($data->id)->toBe(42);
});

it('treats a missing, null or empty performance order as an empty list', function (mixed $order): void {
    $data = SaveRoundData::fromForm(['event_id' => 7, 'name' => 'Final', 'sequence' => 1, 'kind' => 'informational', 'entry_order' => $order]);

    expect($data->entryOrder)->toBe([]);
})->with([
    'null' => [null],
    'an empty list' => [[]],
]);

it('keeps a performance order that is missing from the form as an empty list', function (): void {
    $data = SaveRoundData::fromForm(['event_id' => 7, 'name' => 'Final', 'sequence' => 1, 'kind' => 'informational']);

    expect($data->entryOrder)->toBe([]);
});

it('rejects form state that is missing or not valid and names the field', function (FormCase $case): void {
    $exception = Thrown::by(fn (): mixed => SaveRoundData::fromForm($case->form), InvalidRoundException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemExtensions())->toBe(['field' => $case->field]);
})->with('scoring invalid round forms');

it('describes each invalid round value in words an officer can act on', function (): void {
    expect(InvalidRoundException::invalidField('kind')->problemDetail())->toBe('The round field kind is missing or not valid.')
        ->and(InvalidRoundException::eventNotInCurrentEdition(9)->problemDetail())->toBe('The event of this round is not part of the current edition.')
        ->and(InvalidRoundException::eventCannotChange()->problemDetail())->toBe('A round cannot be moved to another event.')
        ->and(InvalidRoundException::nameRequired()->problemDetail())->toBe('The round needs a name.')
        ->and(InvalidRoundException::nameTooLong()->problemDetail())->toBe('The round name may have at most 255 characters.')
        ->and(InvalidRoundException::sequenceOutOfRange(0)->problemDetail())->toBe('The round sequence must be a whole number from 1 to 65535.')
        ->and(InvalidRoundException::duplicateEntry(4)->problemDetail())->toBe('Entry 4 appears more than once in the performance order.')
        ->and(InvalidRoundException::foreignEntry(4, 7)->problemDetail())->toBe('Entry 4 does not belong to this event.');
});
