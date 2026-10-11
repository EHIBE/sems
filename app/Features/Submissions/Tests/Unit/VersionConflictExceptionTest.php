<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;

function conflictCase(string $case): VersionConflictException
{
    return match ($case) {
        'scope taken' => VersionConflictException::scopeTaken(3, VersionState::Approved),
        'version changed' => VersionConflictException::versionChanged(2, VersionState::Submitted),
        'state not allowed' => VersionConflictException::stateNotAllowed(1, VersionState::UnderReview),
        'already revised' => VersionConflictException::alreadyRevised(2, VersionState::Reopened),
        'event locked' => VersionConflictException::eventLocked(),
        'edition closed' => VersionConflictException::editionClosed(),
        'already resolved' => VersionConflictException::alreadyResolved(),
        'report closed' => VersionConflictException::reportClosed(),
        'in progress' => VersionConflictException::inProgress(),
        default => throw new InvalidArgumentException($case),
    };
}

it('tells the client in the problem extensions whether the same request is worth repeating', function (string $case, array $extensions): void {
    $exception = conflictCase($case);

    expect($exception->problemExtensions())->toBe($extensions)
        ->and($exception->problemType()->status())->toBe(409);
})->with([
    'scope taken' => ['scope taken', ['current' => ['version_number' => 3, 'state' => 'approved'], 'retryable' => false]],
    'version changed' => ['version changed', ['current' => ['version_number' => 2, 'state' => 'submitted'], 'retryable' => false]],
    'state not allowed' => ['state not allowed', ['current' => ['version_number' => 1, 'state' => 'under_review'], 'retryable' => false]],
    'already revised' => ['already revised', ['current' => ['version_number' => 2, 'state' => 'reopened'], 'retryable' => false]],
    'event locked' => ['event locked', ['retryable' => false]],
    'edition closed' => ['edition closed', ['retryable' => false]],
    'already resolved' => ['already resolved', ['retryable' => false]],
    'report closed' => ['report closed', ['retryable' => false]],
    'in progress' => ['in progress', ['retryable' => true]],
]);

it('keeps the retryable flag a real boolean on every conflict', function (string $case): void {
    expect(conflictCase($case)->problemExtensions()['retryable'] ?? null)->toBeBool();
})->with(['scope taken', 'version changed', 'state not allowed', 'already revised', 'event locked', 'edition closed', 'already resolved', 'report closed', 'in progress']);

it('marks the in-progress conflict as the only retryable one', function (): void {
    $retryable = [];

    foreach (['scope taken', 'version changed', 'state not allowed', 'already revised', 'event locked', 'edition closed', 'already resolved', 'report closed', 'in progress'] as $case) {
        if (conflictCase($case)->problemExtensions()['retryable'] === true) {
            $retryable[] = $case;
        }
    }

    expect($retryable)->toBe(['in progress']);
});

it('keeps the documented details', function (): void {
    expect(conflictCase('edition closed')->problemDetail())->toBe('This edition is closed.')
        ->and(conflictCase('event locked')->problemDetail())->toBe('The event is locked and takes no new results.')
        ->and(conflictCase('in progress')->problemDetail())->toBe('The same request is still being processed. Retry shortly.');
});
