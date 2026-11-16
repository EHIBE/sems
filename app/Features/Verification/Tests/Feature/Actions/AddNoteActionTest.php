<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\AddNoteAction;
use App\Features\Verification\DTOs\AddNoteData;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\InvalidDecisionException;
use App\Features\Verification\Exceptions\NotFoundException;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Problems;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Tests\Support\Thrown;

function verificationNoteAction(): AddNoteAction
{
    return resolve(AddNoteAction::class);
}

function verificationNoteAttempt(ActorData $actor, AddNoteData $input): bool
{
    verificationNoteAction()->execute($actor, $input);

    return true;
}

it('records a note on any result without changing its state', function (VersionState $state): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event, $state);

    verificationNoteAction()->execute($tabulator, new AddNoteData($versionId, '  Referee confirmed the final order.  '));

    $decision = Decision::query()->sole();

    expect($decision->decision)->toBe(VerificationDecision::Note);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->reason)->toBe('Referee confirmed the final order.');
    expect($decision->from_state)->toBeNull();
    expect($decision->to_state)->toBeNull();
    expect(VerificationWorld::stateOf($versionId))->toBe($state->value);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'rejected' => VersionState::Rejected,
]);

it('writes an audit row for the note with the note text and no reason', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);

    verificationNoteAction()->execute($tabulator, new AddNoteData($versionId, '  Referee confirmed the final order.  '));

    $audit = AuditRows::all();

    expect($audit)->toHaveCount(1);
    expect($audit[0]['action'])->toBe('result.note_added');
    expect($audit[0]['actor_type'])->toBe('user');
    expect($audit[0]['actor_id'])->toBe($tabulator->id);
    expect($audit[0]['subject_type'])->toBe('result_version');
    expect($audit[0]['subject_id'])->toBe($versionId);
    expect($audit[0]['edition_id'])->toBe($event->editionId);
    expect($audit[0]['reason'])->toBeNull();
    expect($audit[0]['before'])->toBeNull();
    expect($audit[0]['after'])->toBe(['note' => 'Referee confirmed the final order.', 'version_number' => 1]);
});

it('trims the note in the audit row to 200 characters and keeps the whole note in the decision', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    $note = str_repeat('é', 150).str_repeat('x', 150);

    verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, $note));

    $after = AuditRows::all('result.note_added')[0]['after'];

    $excerpt = $after['note'] ?? null;

    expect($excerpt)->toBe(mb_substr($note, 0, 200));
    expect(is_string($excerpt) ? mb_strlen($excerpt) : 0)->toBe(200);
    expect(Decision::query()->sole()->reason)->toBe($note);
});

it('keeps a note of exactly 200 characters whole in the audit row', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, str_repeat('n', 200)));

    expect(AuditRows::all('result.note_added')[0]['after']['note'] ?? null)->toBe(str_repeat('n', 200));
});

it('writes one audit row per note', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, 'First note.'));
    verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, 'Second note.'));

    expect(AuditRows::actions())->toBe(['result.note_added', 'result.note_added']);
    expect(Decision::query()->count())->toBe(2);
});

it('records neither the note nor the audit row when the audit row cannot be written', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::ResultNoteAdded));

    expect(fn () => verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, 'A note.')))->toThrow(RuntimeException::class);

    expect(Decision::query()->count())->toBe(0);
    expect(AuditRows::all())->toBe([]);
});

it('writes no note audit row for a refused or invalid note', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Thrown::by(fn (): bool => verificationNoteAttempt(Users::tabulator(), new AddNoteData($versionId, '  ')), InvalidDecisionException::class);
    Thrown::by(fn (): bool => verificationNoteAttempt(Users::tabulator(), new AddNoteData(999999, 'A note.')), NotFoundException::class);
    Thrown::by(fn (): bool => verificationNoteAttempt(Users::actor(Role::Publication), new AddNoteData($versionId, 'A note.')), ForbiddenException::class);

    expect(AuditRows::all('result.note_added'))->toBe([]);
    expect(AuditRows::actions())->toBe(['auth.denied']);
});

it('accepts a note of exactly one thousand characters and refuses one longer', function (): void {
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $versionId = VerificationWorld::version($event);

    verificationNoteAction()->execute($tabulator, new AddNoteData($versionId, str_repeat('n', 1000)));

    $exception = Thrown::by(fn (): bool => verificationNoteAttempt($tabulator, new AddNoteData($versionId, str_repeat('n', 1001))), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('note');
    expect(Decision::query()->count())->toBe(1);
});

it('refuses an empty note', function (?string $note): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    $exception = Thrown::by(fn (): bool => verificationNoteAttempt(Users::tabulator(), new AddNoteData($versionId, $note)), InvalidDecisionException::class);

    expect(Problems::errors($exception))->toHaveKey('note');
    expect(Decision::query()->count())->toBe(0);
})->with([
    'missing' => [null],
    'blank' => ["  \n "],
]);

it('answers not found for a result that does not exist', function (): void {
    Thrown::by(fn (): bool => verificationNoteAttempt(Users::tabulator(), new AddNoteData(999999, 'A note.')), NotFoundException::class);

    expect(Decision::query()->count())->toBe(0);
});

it('stores a note as plain text and leaves markup alone for the view to encode', function (): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    verificationNoteAction()->execute(Users::tabulator(), new AddNoteData($versionId, '<script>alert(1)</script>'));

    expect(Decision::query()->sole()->reason)->toBe('<script>alert(1)</script>');
});

it('refuses every actor but a COA member to add a note', function (string $name): void {
    $event = VerificationWorld::event();
    $versionId = VerificationWorld::version($event);

    Thrown::by(fn (): bool => verificationNoteAttempt(Users::named($name), new AddNoteData($versionId, 'A note.')), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['reason'])->toBe('verification.note');
    expect(Decision::query()->count())->toBe(0);
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);
