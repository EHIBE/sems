<?php

declare(strict_types=1);

use App\Features\Accounts\Support\AccountRules;

it('normalises a username to trimmed lowercase', function (string $input, string $expected): void {
    expect(AccountRules::normalizeUsername($input))->toBe($expected);
})->with([
    'upper case' => ['VIC.Reyes', 'vic.reyes'],
    'padding' => ['  vic  ', 'vic'],
    'already clean' => ['vic_reyes-2', 'vic_reyes-2'],
    'multibyte' => ['ÉMILE', 'émile'],
]);

it('normalises an email to trimmed lowercase', function (): void {
    expect(AccountRules::normalizeEmail('  Cora@Example.TEST '))->toBe('cora@example.test');
});

it('requires a name, a username and an email for a staff account', function (): void {
    expect(AccountRules::name())->toContain('required')
        ->and(AccountRules::username())->toContain('required')
        ->and(AccountRules::requiredEmail())->toContain('required');
});

it('lets the email be left out for a volunteer', function (): void {
    expect(AccountRules::optionalEmail())->toContain('nullable');
    expect(AccountRules::optionalEmail())->not->toContain('required');
});
