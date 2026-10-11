<?php

declare(strict_types=1);

use App\Features\Editions\Models\Casts\DateOnly;
use App\Features\Editions\Models\Edition;
use Carbon\CarbonImmutable;

it('reads a stored date as an immutable date at the start of the day', function (string $stored): void {
    $date = (new DateOnly)->get(new Edition, 'starts_on', $stored, []);

    expect($date)->toBeInstanceOf(CarbonImmutable::class)
        ->and($date->toDateTimeString())->toBe('2026-12-12 00:00:00');
})->with([
    'plain date' => '2026-12-12',
    'date with a time part' => '2026-12-12 00:00:00',
]);

it('writes a date or a date time as a plain date string', function (CarbonImmutable|string $value): void {
    expect((new DateOnly)->set(new Edition, 'starts_on', $value, []))->toBe('2026-12-12');
})->with([
    'immutable date' => fn (): CarbonImmutable => CarbonImmutable::parse('2026-12-12'),
    'date time' => fn (): CarbonImmutable => CarbonImmutable::parse('2026-12-12 17:45:00'),
    'string' => '2026-12-12',
]);

it('refuses values that are not dates', function (): void {
    $cast = new DateOnly;

    expect(fn (): CarbonImmutable => $cast->get(new Edition, 'starts_on', null, []))->toThrow(InvalidArgumentException::class, 'The starts_on attribute must hold a date.')
        ->and(fn (): string => $cast->set(new Edition, 'starts_on', null, []))->toThrow(InvalidArgumentException::class, 'The starts_on attribute must be set from a date.');
});
