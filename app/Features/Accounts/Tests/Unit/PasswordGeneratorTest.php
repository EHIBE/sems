<?php

declare(strict_types=1);

use App\Features\Accounts\Support\PasswordGenerator;

it('generates a password of the fixed length with every character class', function (): void {
    $generator = new PasswordGenerator;

    foreach (range(1, 300) as $round) {
        $password = $generator->generate();

        expect(strlen($password))->toBe(PasswordGenerator::LENGTH)
            ->and($password)->toMatch('/[a-z]/')
            ->and($password)->toMatch('/[A-Z]/')
            ->and($password)->toMatch('/[0-9]/')
            ->and($password)->toMatch('/[!#$%*+\-=?@]/');
    }
});

it('meets the production password minimum of 12 characters', function (): void {
    expect(PasswordGenerator::LENGTH)->toBeGreaterThanOrEqual(12);
});

it('avoids look-alike characters and characters that need escaping on screen', function (): void {
    $generator = new PasswordGenerator;

    foreach (range(1, 300) as $round) {
        expect($generator->generate())->not->toMatch('/[lIO01<>&"\'\s]/');
    }
});

it('never repeats a password across many generations', function (): void {
    $generator = new PasswordGenerator;
    $seen = [];

    foreach (range(1, 500) as $round) {
        $seen[$generator->generate()] = true;
    }

    expect($seen)->toHaveCount(500);
});

it('places the guaranteed characters at varying positions', function (): void {
    $generator = new PasswordGenerator;
    $firstCharacterIsLowercase = 0;

    foreach (range(1, 400) as $round) {
        if (ctype_lower($generator->generate()[0])) {
            $firstCharacterIsLowercase++;
        }
    }

    expect($firstCharacterIsLowercase)->toBeGreaterThan(20)->toBeLessThan(400);
});
