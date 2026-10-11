<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Filament\Support\EditionFormData;

it('builds the save input from form data, the record id and the stored kind', function (): void {
    $input = EditionFormData::edition([
        'name' => 'Intramurals 2026',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'release_delay_minutes' => 90,
    ], 7, EditionKind::Real);

    expect($input->id)->toBe(7)
        ->and($input->name)->toBe('Intramurals 2026')
        ->and($input->year)->toBe(2026)
        ->and($input->startsOn->toDateString())->toBe('2026-12-12')
        ->and($input->endsOn->toDateString())->toBe('2026-12-19')
        ->and($input->releaseDelayMinutes)->toBe(90)
        ->and($input->kind)->toBe(EditionKind::Real);
});

it('reads whole numbers from digit strings and from integers', function (): void {
    $fromStrings = EditionFormData::edition([
        'name' => 'A',
        'year' => '2026',
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-12',
        'release_delay_minutes' => '0',
    ], null, EditionKind::Rehearsal);

    expect($fromStrings->id)->toBeNull()
        ->and($fromStrings->year)->toBe(2026)
        ->and($fromStrings->releaseDelayMinutes)->toBe(0)
        ->and($fromStrings->kind)->toBe(EditionKind::Rehearsal);
});

it('builds the rehearsal input from form data', function (): void {
    $input = EditionFormData::rehearsal([
        'name' => 'Training run',
        'year' => '2026',
        'starts_on' => '2026-11-28',
        'ends_on' => '2026-12-05',
        'release_delay_minutes' => '120',
    ]);

    expect($input->name)->toBe('Training run')
        ->and($input->year)->toBe(2026)
        ->and($input->startsOn->toDateString())->toBe('2026-11-28')
        ->and($input->endsOn->toDateString())->toBe('2026-12-05')
        ->and($input->releaseDelayMinutes)->toBe(120);
});

it('rejects a number that is not whole', function (mixed $value): void {
    $attempt = fn (): CreateRehearsalEditionData => EditionFormData::rehearsal([
        'name' => 'Training run',
        'year' => 2026,
        'starts_on' => '2026-11-28',
        'ends_on' => '2026-12-05',
        'release_delay_minutes' => $value,
    ]);

    expect($attempt)->toThrow(InvalidArgumentException::class, 'The release_delay_minutes value must be a whole number.');
})->with([
    'missing' => [null],
    'decimal' => ['1.5'],
    'text' => ['soon'],
    'float' => [1.5],
]);

it('rejects a missing text value', function (): void {
    $attempt = fn (): CreateRehearsalEditionData => EditionFormData::rehearsal([
        'year' => 2026,
        'starts_on' => '2026-11-28',
        'ends_on' => '2026-12-05',
        'release_delay_minutes' => 120,
    ]);

    expect($attempt)->toThrow(InvalidArgumentException::class);
});
