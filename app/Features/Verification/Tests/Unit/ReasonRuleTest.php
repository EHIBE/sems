<?php

declare(strict_types=1);

use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Support\ReasonRule;
use App\Features\Verification\Tests\Support\Problems;
use App\Shared\Core\Problems\ProblemType;
use Tests\Support\Thrown;

it('trims a reason and keeps it', function (): void {
    expect(ReasonRule::required("  The sheet is clear.\n", ReasonRule::REJECT_MINIMUM))->toBe('The sheet is clear.');
});

it('counts characters after trimming and not bytes', function (): void {
    expect(ReasonRule::required('  ñandú ñandú  ', 11))->toBe('ñandú ñandú');
    expect(fn (): string => ReasonRule::required('ñandú ñandú', 12))->toThrow(InvalidDecisionException::class);
});

it('accepts a reason of exactly the minimum and refuses one character less', function (int $minimum): void {
    expect(ReasonRule::required(str_repeat('a', $minimum), $minimum))->toBe(str_repeat('a', $minimum));

    $exception = Thrown::by(fn (): string => ReasonRule::required(str_repeat('a', $minimum - 1), $minimum), InvalidDecisionException::class);

    expect($exception->problemExtensions()['errors'] ?? null)->toBe(['reason' => ["The reason needs at least {$minimum} characters."]]);
})->with([
    'reject' => [ReasonRule::REJECT_MINIMUM],
    'correct' => [ReasonRule::CORRECT_MINIMUM],
    'reopen' => [ReasonRule::REOPEN_MINIMUM],
]);

it('refuses a missing or blank reason under the field name it was given', function (?string $reason): void {
    $exception = Thrown::by(fn (): string => ReasonRule::required($reason, ReasonRule::ANY_MINIMUM, 'justification'), InvalidDecisionException::class);

    expect($exception->problemExtensions()['errors'] ?? null)->toBe(['justification' => ['A reason is required.']]);
    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
})->with([null, '', "  \t\n "]);

it('accepts a reason of the maximum length and refuses a longer one', function (): void {
    expect(mb_strlen(ReasonRule::required(str_repeat('x', ReasonRule::MAXIMUM))))->toBe(ReasonRule::MAXIMUM);

    $exception = Thrown::by(fn (): string => ReasonRule::required(str_repeat('x', ReasonRule::MAXIMUM + 1)), InvalidDecisionException::class);

    expect($exception->problemExtensions()['errors'] ?? null)->toBe(['reason' => ['The reason may have at most 1000 characters.']]);
});

it('checks a note the same way under the note field', function (): void {
    expect(ReasonRule::note('  A note.  '))->toBe('A note.');
    expect(mb_strlen(ReasonRule::note(str_repeat('n', ReasonRule::NOTE_MAXIMUM))))->toBe(ReasonRule::NOTE_MAXIMUM);

    $empty = Thrown::by(fn (): string => ReasonRule::note(' '), InvalidDecisionException::class);
    $long = Thrown::by(fn (): string => ReasonRule::note(str_repeat('n', ReasonRule::NOTE_MAXIMUM + 1)), InvalidDecisionException::class);

    expect(array_keys(Problems::errors($empty)))->toBe(['note']);
    expect(array_keys(Problems::errors($long)))->toBe(['note']);
});
