<?php

declare(strict_types=1);

use App\Features\Settings\Models\Setting;
use App\Features\Settings\Tests\Support\EditionRows;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;

it('refuses a second global row for the same key', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 30]);

    expect(fn (): Setting => Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 45]))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(1);
});

it('refuses a second row for the same key and edition', function (): void {
    $edition = EditionRows::insert();
    Setting::query()->create(['edition_id' => $edition, 'key' => 'verification.sla_minutes', 'value' => 30]);

    expect(fn (): Setting => Setting::query()->create(['edition_id' => $edition, 'key' => 'verification.sla_minutes', 'value' => 45]))
        ->toThrow(UniqueConstraintViolationException::class);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(1);
});

it('allows one global row and one row per edition for the same key', function (): void {
    Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 30]);
    Setting::query()->create(['edition_id' => EditionRows::insert(), 'key' => 'verification.sla_minutes', 'value' => 20]);
    Setting::query()->create(['edition_id' => EditionRows::insert('Another edition'), 'key' => 'verification.sla_minutes', 'value' => 25]);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(3);
});

it('derives the edition scope from the edition id', function (): void {
    $edition = EditionRows::insert();
    $global = Setting::query()->create(['key' => 'verification.sla_minutes', 'value' => 30]);
    $scoped = Setting::query()->create(['edition_id' => $edition, 'key' => 'verification.sla_minutes', 'value' => 20]);

    expect(Setting::query()->whereKey($global->id)->value('edition_scope'))->toBe(0)
        ->and(Setting::query()->whereKey($scoped->id)->value('edition_scope'))->toBe($edition);
});

it('refuses a value for an edition that does not exist', function (): void {
    expect(fn (): Setting => Setting::query()->create(['edition_id' => 999, 'key' => 'verification.sla_minutes', 'value' => 20]))
        ->toThrow(QueryException::class);

    expect(Setting::query()->where('key', 'not like', 'branding.%')->count())->toBe(0);
});

it('keeps the type of a stored scalar value', function (int|bool|string $value): void {
    $setting = Setting::query()->create(['key' => 'any.key', 'value' => $value]);

    expect(Setting::query()->findOrFail($setting->id)->getAttribute('value'))->toBe($value);
})->with([
    'zero' => 0,
    'number' => 45,
    'true' => true,
    'false' => false,
    'empty text' => '',
    'text' => 'We keep scores only.',
]);
