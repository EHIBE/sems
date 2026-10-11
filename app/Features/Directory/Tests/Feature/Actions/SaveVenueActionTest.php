<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\SaveVenueAction;
use App\Features\Directory\DTOs\SaveVenueData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Venue;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function libraryInput(?int $id = null, ?string $notes = null): SaveVenueData
{
    return new SaveVenueData(id: $id, name: 'Library', notes: $notes);
}

it('creates a venue and audits the new values', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $saved = app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput(notes: 'Quiet hours apply.'));

    expect($saved->name)->toBe('Library')
        ->and($saved->notes)->toBe('Quiet hours apply.');

    assertDatabaseHas('venues', ['id' => $saved->id, 'name' => 'Library', 'notes' => 'Quiet hours apply.']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('venue')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toEqual(['name' => 'Library', 'notes' => 'Quiet hours apply.']);
});

it('lets an SSG officer and a JPG admin save a venue', function (User $user): void {
    $saved = app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput());

    assertDatabaseHas('venues', ['id' => $saved->id, 'name' => 'Library', 'notes' => null]);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('updates a venue and audits only the changed fields with their previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $venue = Venue::factory()->create(['name' => 'Library']);

    $saved = app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput($venue->id, 'Closed on Sundays.'));

    expect($saved->notes)->toBe('Closed on Sundays.');

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($venue->id)
        ->and($audit[0]['before'])->toEqual(['notes' => null])
        ->and($audit[0]['after'])->toEqual(['notes' => 'Closed on Sundays.']);
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $venue = Venue::factory()->create(['name' => 'Library']);

    $saved = app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput($venue->id));

    expect($saved->id)->toBe($venue->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('refuses roles that may not manage the directory and audits the denied attempt', function (User $user): void {
    $attempt = fn (): mixed => app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput());

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('venues', 0);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'venue',
        'subject_id' => null,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('rejects a duplicate name with a validation problem and writes nothing', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    Venue::factory()->create(['name' => 'Library']);

    $attempt = fn (): mixed => app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput());

    $exception = Thrown::by($attempt, DuplicateRecordException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('A venue with this name already exists.')
        ->and($exception->problemExtensions())->toBe(['record' => 'venue', 'field' => 'name']);
    assertDatabaseCount('venues', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('rolls the new venue back when the audit row cannot be written', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('venues', 0);
});

it('reports an unknown venue as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = fn (): mixed => app(SaveVenueAction::class)->execute($user->toActorData(), libraryInput(999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});
