<?php

declare(strict_types=1);

use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Support\IssuedPin;
use App\Features\Judging\Support\PinIssuer;
use App\Features\Judging\Tests\Support\ScriptedHasher;
use Tests\Support\Thrown;

it('draws a six digit pin and hashes it', function (): void {
    $issued = new PinIssuer(new ScriptedHasher([]))->issue([]);

    expect($issued->plain)->toMatch('/^\d{6}$/');
    expect($issued->hash)->toBe('scripted:'.$issued->plain);
});

it('draws different pins', function (): void {
    $issuer = new PinIssuer(new ScriptedHasher([]));
    $pins = [];

    for ($draw = 1; $draw <= 20; $draw++) {
        $pins[] = $issuer->issue([])->plain;
    }

    expect(count(array_unique($pins)))->toBeGreaterThan(10);
});

it('can draw a pin with leading zeros', function (): void {
    $issuer = new PinIssuer(new ScriptedHasher([]));
    $seen = false;

    for ($draw = 1; $draw <= 3000 && ! $seen; $draw++) {
        $seen = str_starts_with($issuer->issue([])->plain, '0');
    }

    expect($seen)->toBeTrue();
});

it('draws again when the pin opens another event of the same judge', function (): void {
    $hasher = new ScriptedHasher([true, true, false]);

    $issued = new PinIssuer($hasher)->issue(['hash-of-the-other-event']);

    expect($hasher->checked)->toHaveCount(3);
    expect($issued->plain)->toBe($hasher->checked[2]);
});

it('gives up after twenty draws that all clash', function (): void {
    $hasher = new ScriptedHasher(array_fill(0, 40, true));

    $exception = Thrown::by(fn (): IssuedPin => new PinIssuer($hasher)->issue(['hash-of-the-other-event']), InvalidJudgingActionException::class);

    expect($exception->problemDetail())->toBe('The PIN cannot be issued.');
    expect($hasher->checked)->toHaveCount(PinIssuer::MAX_ATTEMPTS);
});
