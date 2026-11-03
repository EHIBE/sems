<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\SaveDepartmentAction;
use App\Features\Directory\Contracts\DirectoryChangeFollowUp;
use App\Features\Directory\DTOs\SaveDepartmentData;
use App\Features\Directory\Exceptions\DuplicateRecordException;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Features\Directory\Tests\Support\RecordingDirectoryFollowUp;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

function businessCollegeInput(?int $id = null): SaveDepartmentData
{
    return new SaveDepartmentData(
        id: $id,
        code: 'BC',
        name: 'Business College',
        teamName: 'Red Lions',
        colorFill: '#C8102E',
        colorText: '#FFFFFF',
        colorOutline: null,
    );
}

it('creates a department and audits the new values', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $saved = app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($saved->code)->toBe('BC')
        ->and($saved->teamName)->toBe('Red Lions')
        ->and($saved->colorOutline)->toBeNull()
        ->and($saved->logoPath)->toBeNull();

    assertDatabaseHas('departments', [
        'id' => $saved->id,
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_type'])->toBe('user')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('department')
        ->and($audit[0]['subject_id'])->toBe($saved->id)
        ->and($audit[0]['before'])->toBeNull()
        ->and($audit[0]['after'])->toEqual([
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ]);
});

it('lets an SSG officer and a JPG admin save a department', function (User $user): void {
    $saved = app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());

    assertDatabaseHas('departments', ['id' => $saved->id, 'code' => 'BC']);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('updates a department and audits only the changed fields with their previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'color_outline' => null,
    ]);

    $saved = app(SaveDepartmentAction::class)->execute($user->toActorData(), new SaveDepartmentData(
        id: $department->id,
        code: 'CHS',
        name: 'College of Health Science',
        teamName: 'White Wolves',
        colorFill: '#FFFFFF',
        colorText: '#000000',
        colorOutline: '#6B7280',
    ));

    expect($saved->id)->toBe($department->id)
        ->and($saved->name)->toBe('College of Health Science')
        ->and($saved->colorOutline)->toBe('#6B7280');

    assertDatabaseHas('departments', [
        'id' => $department->id,
        'name' => 'College of Health Science',
        'color_outline' => '#6B7280',
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['subject_id'])->toBe($department->id)
        ->and($audit[0]['before'])->toEqual([
            'name' => 'College of Health Sciences',
            'color_outline' => null,
        ])
        ->and($audit[0]['after'])->toEqual([
            'name' => 'College of Health Science',
            'color_outline' => '#6B7280',
        ]);
});

it('writes nothing and audits nothing when the input equals the stored values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
        'color_outline' => null,
    ]);

    $saved = app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($department->id));

    expect($saved->id)->toBe($department->id)
        ->and(AuditLogReader::all())->toBe([]);
});

it('never touches the logo path of a department', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create(['code' => 'BC', 'logo_path' => 'logos/bc.png']);

    $saved = app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($department->id));

    expect($saved->logoPath)->toBe('logos/bc.png');
    assertDatabaseHas('departments', ['id' => $department->id, 'logo_path' => 'logos/bc.png']);
});

it('refuses roles that may not manage the directory and audits the denied attempt', function (User $user): void {
    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseCount('departments', 0);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'department',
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

it('leaves a department unchanged when a forbidden role tries to update it', function (): void {
    $user = User::factory()->tvpStaff()->create();
    $department = Department::factory()->create(['code' => 'BC', 'name' => 'Business College']);

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), new SaveDepartmentData(
        id: $department->id,
        code: 'BC',
        name: 'Hijacked',
        teamName: 'Red Lions',
        colorFill: '#C8102E',
        colorText: '#FFFFFF',
        colorOutline: null,
    ));

    expect($attempt)->toThrow(ForbiddenException::class);
    assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Business College']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['subject_id'])->toBe($department->id);
});

it('rejects a duplicate code with a validation problem and writes nothing', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    Department::factory()->create(['code' => 'BC']);

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());

    $exception = Thrown::by($attempt, DuplicateRecordException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('A department with this code already exists.')
        ->and($exception->problemExtensions())->toBe(['record' => 'department', 'field' => 'code']);
    assertDatabaseCount('departments', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('rolls the new department back when the audit row cannot be written', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseCount('departments', 0);
});

it('rolls an update back when the audit row cannot be written', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create(['code' => 'BC', 'name' => 'Old name']);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($department->id));

    expect($attempt)->toThrow(RuntimeException::class);
    assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Old name']);
});

it('reports an unknown department as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput(999));

    expect($attempt)->toThrow(ModelNotFoundException::class);
    expect(AuditLogReader::all())->toBe([]);
});

it('asks for the follow-up once when a saved department changes', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create(['code' => 'BC', 'color_fill' => '#FFFFFF']);
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($department->id));

    expect($followUp->departmentChanges)->toBe(1)
        ->and($followUp->categoryChanges)->toBe(0);
});

it('skips the follow-up for a new department and for a save without a change', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $followUp = new RecordingDirectoryFollowUp;
    app()->instance(DirectoryChangeFollowUp::class, $followUp);

    $created = app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput());
    app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($created->id));

    expect($followUp->departmentChanges)->toBe(0);
});

it('rolls the change and its audit row back when the follow-up fails', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create(['code' => 'BC', 'color_fill' => '#FFFFFF']);
    app()->instance(DirectoryChangeFollowUp::class, new RecordingDirectoryFollowUp(fails: true));

    $attempt = fn (): mixed => app(SaveDepartmentAction::class)->execute($user->toActorData(), businessCollegeInput($department->id));

    expect($attempt)->toThrow(RuntimeException::class, 'The standings could not be refreshed.');
    assertDatabaseHas('departments', ['id' => $department->id, 'color_fill' => '#FFFFFF']);
    expect(AuditLogReader::all())->toBe([]);
});
