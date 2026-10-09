<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Actions\DeleteDepartmentAction;
use App\Features\Directory\Exceptions\ForbiddenException;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Tests\Support\AuditLogReader;
use App\Features\Directory\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Core\Problems\RecordInUseException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

it('deletes an unused department and audits its previous values', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->withOutline('#6B7280')->create([
        'code' => 'CHS',
        'name' => 'College of Health Sciences',
        'team_name' => 'White Wolves',
        'color_fill' => '#FFFFFF',
        'color_text' => '#000000',
        'logo_path' => 'logos/chs.png',
    ]);

    app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);

    assertModelMissing($department);
    expect(Department::withTrashed()->find($department->id))->toBeNull();

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('department')
        ->and($audit[0]['subject_id'])->toBe($department->id)
        ->and($audit[0]['after'])->toBeNull()
        ->and($audit[0]['before'])->toEqual([
            'code' => 'CHS',
            'name' => 'College of Health Sciences',
            'team_name' => 'White Wolves',
            'color_fill' => '#FFFFFF',
            'color_text' => '#000000',
            'color_outline' => '#6B7280',
            'logo_path' => 'logos/chs.png',
        ]);
});

it('lets an SSG officer and a JPG admin delete a department', function (User $user): void {
    $department = Department::factory()->create();

    app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);

    assertModelMissing($department);
})->with([
    'ssg_officer' => fn (): User => User::factory()->ssgOfficer()->create(),
    'jpg_admin' => fn (): User => User::factory()->jpgAdmin()->create(),
]);

it('refuses to delete a department that users still belong to', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create();
    User::factory()->volunteer()->inDepartment($department->id)->create();

    $attempt = function () use ($user, $department): void {
        app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);
    };

    $exception = Thrown::by($attempt, RecordInUseException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This department is still used by other records and cannot be deleted.')
        ->and($exception->problemExtensions())->toBe(['record' => 'department']);
    assertModelExists($department);
    expect($department->fresh()?->trashed())->toBeFalse()
        ->and(AuditLogReader::all())->toBe([]);
});

it('still refuses to delete a department that only soft-deleted users belong to', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create();
    $volunteer = User::factory()->volunteer()->inDepartment($department->id)->create();
    $volunteer->delete();

    $attempt = function () use ($user, $department): void {
        app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);
    };

    expect($attempt)->toThrow(RecordInUseException::class);
    assertModelExists($department);
});

it('refuses roles that may not manage the directory, keeps the department and audits the attempt', function (User $user): void {
    $department = Department::factory()->create();

    $attempt = function () use ($user, $department): void {
        app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);
    };

    expect($attempt)->toThrow(ForbiddenException::class);
    assertModelExists($department);
    expect(AuditLogReader::all())->toBe([[
        'action' => 'auth.denied',
        'actor_type' => 'user',
        'actor_id' => $user->id,
        'subject_type' => 'department',
        'subject_id' => $department->id,
        'before' => null,
        'after' => null,
        'reason' => 'directory.manage',
    ]]);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps the department when the audit row cannot be written', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    $department = Department::factory()->create();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = function () use ($user, $department): void {
        app(DeleteDepartmentAction::class)->execute($user->toActorData(), $department->id);
    };

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    assertDatabaseHas('departments', ['id' => $department->id]);
});

it('reports an unknown department as not found without auditing', function (): void {
    $user = User::factory()->ssgOfficer()->create();

    $attempt = function () use ($user): void {
        app(DeleteDepartmentAction::class)->execute($user->toActorData(), 999);
    };

    expect($attempt)->toThrow(ModelNotFoundException::class);
    assertDatabaseCount('audit_log', 0);
});
