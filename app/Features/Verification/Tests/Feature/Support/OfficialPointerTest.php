<?php

declare(strict_types=1);

use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Exceptions\ScopeMismatchException;
use App\Features\Verification\Support\OfficialPointer;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Authorization\ActorData;
use Tests\Support\Thrown;

function verificationLoaded(int $versionId): ResultVersionData
{
    $version = resolve(ResultVersions::class)->find($versionId);

    assert($version instanceof ResultVersionData);

    return $version;
}

function verificationPoint(ActorData $actor, ?int $roundId, ResultVersionData $version): bool
{
    resolve(OfficialPointer::class)->point($actor, $roundId, $version);

    return true;
}

it('points the event at a final ranking version and the round at a round version', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $final = VerificationWorld::version($event, VersionState::Approved);
    $round = VerificationWorld::version($event, VersionState::Approved, roundId: $roundId);
    $tabulator = Users::tabulator();
    $pointer = resolve(OfficialPointer::class);

    $pointer->point($tabulator, null, verificationLoaded($final));
    $pointer->point($tabulator, $roundId, verificationLoaded($round));

    expect(VerificationWorld::officialVersion($event->eventId))->toBe($final);
    expect(VerificationWorld::roundOfficialVersion($roundId))->toBe($round);
    expect(AuditRows::actions())->toBe(['event.updated', 'round.updated']);
});

it('reads the version a scope points at', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $final = VerificationWorld::version($event, VersionState::Approved);
    $round = VerificationWorld::version($event, VersionState::Approved, roundId: $roundId);
    $pointer = resolve(OfficialPointer::class);

    expect($pointer->currentVersionId(verificationLoaded($final)))->toBeNull();
    expect($pointer->currentVersionId(verificationLoaded($round)))->toBeNull();

    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::pointRound($roundId, $round);

    expect($pointer->currentVersionId(verificationLoaded($final)))->toBe($final);
    expect($pointer->currentVersionId(verificationLoaded($round)))->toBe($round);
});

it('refuses a round result that is pointed at another round than its own', function (): void {
    $event = VerificationWorld::event();
    $own = VerificationWorld::round($event->eventId, 1);
    $other = VerificationWorld::round($event->eventId, 2);
    $version = VerificationWorld::version($event, VersionState::Approved, roundId: $own);

    $exception = Thrown::by(fn (): bool => verificationPoint(Users::tabulator(), $other, verificationLoaded($version)), ScopeMismatchException::class);

    expect($exception->problemExtensions()['round_id'] ?? null)->toBe($other);
    expect(VerificationWorld::roundOfficialVersion($other))->toBeNull();
    expect(AuditRows::actions())->toBe([]);
});

it('refuses a round result that is pointed at as the final ranking', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $version = VerificationWorld::version($event, VersionState::Approved, roundId: $roundId);

    Thrown::by(fn (): bool => verificationPoint(Users::tabulator(), null, verificationLoaded($version)), ScopeMismatchException::class);

    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
});

it('refuses a round that belongs to another event than the result', function (): void {
    $event = VerificationWorld::event();
    $other = VerificationWorld::event();
    $foreignRound = VerificationWorld::round($other->eventId);
    $version = VerificationWorld::version($event, VersionState::Approved, roundId: $foreignRound);
    $pointer = resolve(OfficialPointer::class);

    $exception = Thrown::by(fn (): bool => verificationPoint(Users::tabulator(), $foreignRound, verificationLoaded($version)), ScopeMismatchException::class);

    expect($exception->problemExtensions()['event_id'] ?? null)->toBe($event->eventId);
    Thrown::by(fn () => $pointer->currentVersionId(verificationLoaded($version)), ScopeMismatchException::class);
    expect(VerificationWorld::roundOfficialVersion($foreignRound))->toBeNull();
});

it('refuses a round that does not exist', function (): void {
    $event = VerificationWorld::event();
    $roundId = VerificationWorld::round($event->eventId);
    $stored = verificationLoaded(VerificationWorld::version($event, VersionState::Approved, roundId: $roundId));
    $missingRound = $roundId + 1000;
    $version = new ResultVersionData(
        id: $stored->id,
        eventId: $stored->eventId,
        roundId: $missingRound,
        versionNumber: $stored->versionNumber,
        state: $stored->state,
        corrected: $stored->corrected,
        clientUuid: $stored->clientUuid,
        createdBy: $stored->createdBy,
        remarks: $stored->remarks,
        clientCreatedAt: $stored->clientCreatedAt,
        photosExpected: $stored->photosExpected,
        photosReceived: $stored->photosReceived,
        reopenedFromId: $stored->reopenedFromId,
        submittedAt: $stored->submittedAt,
        approvedAt: $stored->approvedAt,
        releaseAt: $stored->releaseAt,
        publishedAt: $stored->publishedAt,
        lockedAt: $stored->lockedAt,
        entries: $stored->entries,
    );

    Thrown::by(fn (): bool => verificationPoint(Users::tabulator(), $missingRound, $version), ScopeMismatchException::class);
    Thrown::by(fn () => resolve(OfficialPointer::class)->currentVersionId($version), ScopeMismatchException::class);
    expect(VerificationWorld::roundOfficialVersion($roundId))->toBeNull();
});

it('refuses everyone but COA and the system to move a pointer', function (string $name): void {
    $event = VerificationWorld::event();
    $version = VerificationWorld::version($event, VersionState::Approved);

    expect(fn (): bool => verificationPoint(Users::named($name), null, verificationLoaded($version)))->toThrow(ForbiddenException::class);

    expect(VerificationWorld::officialVersion($event->eventId))->toBeNull();
})->with(['admin', 'organizer', 'publication', 'volunteer', 'judge']);
