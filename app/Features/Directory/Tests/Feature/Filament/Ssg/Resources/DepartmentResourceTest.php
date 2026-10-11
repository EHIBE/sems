<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\CreateDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\EditDepartment;
use App\Features\Directory\Filament\Ssg\Resources\DepartmentResource\Pages\ListDepartments;
use App\Features\Directory\Models\Department;
use App\Features\Directory\Tests\Support\AuditLogReader;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists departments by code with the colour, the code and the team name side by side', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $shs = Department::factory()->create(['code' => 'SHS', 'team_name' => 'Yellow Tamaraws']);
    $bc = Department::factory()->create(['code' => 'BC', 'team_name' => 'Red Lions']);

    Livewire::test(ListDepartments::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$bc, $shs], inOrder: true)
        ->assertSeeText('BC')
        ->assertSeeText('Red Lions')
        ->assertSeeText('SHS')
        ->assertSeeText('Yellow Tamaraws');
});

it('encodes department names that contain markup', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Department::factory()->create(['code' => 'XSS', 'name' => '<script>alert(1)</script>', 'team_name' => '<b>Wolves</b>']);

    Livewire::test(ListDepartments::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<b>Wolves</b>');
});

it('creates a department through the save action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);

    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('departments', ['code' => 'BC', 'team_name' => 'Red Lions', 'color_outline' => null]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('directory.updated')
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_type'])->toBe('department')
        ->and($audit[0]['before'])->toBeNull();
});

it('shows a required error for every empty department field except the outline', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateDepartment::class)
        ->fillForm(['code' => '', 'name' => '', 'team_name' => '', 'color_fill' => '', 'color_text' => ''])
        ->call('create')
        ->assertHasFormErrors([
            'code' => 'required',
            'name' => 'required',
            'team_name' => 'required',
            'color_fill' => 'required',
            'color_text' => 'required',
        ])
        ->assertHasNoFormErrors(['color_outline']);

    assertDatabaseCount('departments', 0);
});

it('rejects a department colour that is not a six-digit hex value', function (string $field): void {
    actingAs(User::factory()->ssgOfficer()->create());

    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
            'color_outline' => null,
            $field => 'red; background: url(//evil.example)',
        ])
        ->call('create')
        ->assertHasFormErrors([$field => 'regex']);

    assertDatabaseCount('departments', 0);
})->with(['color_fill', 'color_text', 'color_outline']);

it('rejects a department code that already exists', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Department::factory()->create(['code' => 'BC']);

    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
        ])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);

    assertDatabaseCount('departments', 1);
});

it('tells the officer when another save takes the code first and stores nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    Department::creating(function (): void {
        DB::table('departments')->insert([
            'code' => 'BC',
            'name' => 'Other',
            'team_name' => 'Other',
            'color_fill' => '#000000',
            'color_text' => '#FFFFFF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(CreateDepartment::class)
        ->fillForm([
            'code' => 'BC',
            'name' => 'Business College',
            'team_name' => 'Red Lions',
            'color_fill' => '#C8102E',
            'color_text' => '#FFFFFF',
        ])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('departments', 0);
    expect(AuditLogReader::all())->toBe([]);
});

it('tells the officer when another save takes the new code first and changes nothing', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $department = Department::factory()->create(['code' => 'BC', 'name' => 'Business College']);
    Department::updating(function (): void {
        DB::table('departments')->insert([
            'code' => 'CHS',
            'name' => 'Other',
            'team_name' => 'Other',
            'color_fill' => '#000000',
            'color_text' => '#FFFFFF',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->fillForm(['code' => 'CHS'])
        ->call('save')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('departments', 1);
    assertDatabaseHas('departments', ['id' => $department->id, 'code' => 'BC']);
});

it('leaves soft-deleted departments out of the list', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $kept = Department::factory()->create();
    $removed = Department::factory()->trashed()->create();

    Livewire::test(ListDepartments::class)
        ->assertCanSeeTableRecords([$kept])
        ->assertCanNotSeeTableRecords([$removed]);
});

it('edits a department through the save action and audits the change', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $department = Department::factory()->create([
        'code' => 'BC',
        'name' => 'Business College',
        'team_name' => 'Red Lions',
        'color_fill' => '#C8102E',
        'color_text' => '#FFFFFF',
    ]);

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->assertFormSet(['code' => 'BC', 'team_name' => 'Red Lions'])
        ->fillForm(['team_name' => 'Crimson Lions'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('departments', ['id' => $department->id, 'code' => 'BC', 'team_name' => 'Crimson Lions']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($department->id)
        ->and($audit[0]['before'])->toEqual(['team_name' => 'Red Lions'])
        ->and($audit[0]['after'])->toEqual(['team_name' => 'Crimson Lions']);
});

it('keeps the logo of a department when the form is saved', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $department = Department::factory()->create(['logo_path' => 'logos/bc.png']);

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Renamed', 'logo_path' => 'logos/bc.png']);
});

it('deletes an unused department from the table through the delete action and audits it', function (): void {
    $user = User::factory()->ssgOfficer()->create();
    actingAs($user);
    $department = Department::factory()->create();

    Livewire::test(ListDepartments::class)
        ->callTableAction('delete', $department);

    assertModelMissing($department);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($department->id)
        ->and($audit[0]['after'])->toBeNull();
});

it('deletes a department from its edit page', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $department = Department::factory()->create();

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect();

    assertModelMissing($department);
});

it('tells the officer a department with users cannot be deleted and keeps it', function (): void {
    actingAs(User::factory()->ssgOfficer()->create());
    $department = Department::factory()->create();
    User::factory()->volunteer()->inDepartment($department->id)->create();

    Livewire::test(ListDepartments::class)
        ->callTableAction('delete', $department)
        ->assertNotified('Validation failed');

    assertModelExists($department);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets every role open the list and only SSG officers and JPG admins create', function (User $user, bool $canCreate): void {
    actingAs($user);

    expect(DepartmentResource::canViewAny())->toBeTrue()
        ->and(DepartmentResource::canCreate())->toBe($canCreate);
})->with([
    'ssg_officer' => [fn (): User => User::factory()->ssgOfficer()->create(), true],
    'jpg_admin' => [fn (): User => User::factory()->jpgAdmin()->create(), true],
    'coa_member' => [fn (): User => User::factory()->coaMember()->create(), false],
    'tvp_staff' => [fn (): User => User::factory()->tvpStaff()->create(), false],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), false],
]);

it('shows read-only roles the list without edit or delete actions', function (User $user): void {
    actingAs($user);
    $department = Department::factory()->create();

    Livewire::test(ListDepartments::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$department])
        ->assertTableActionHidden('edit', $department)
        ->assertTableActionHidden('delete', $department);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('forbids read-only roles from opening the create and edit pages', function (User $user): void {
    actingAs($user);
    $department = Department::factory()->create();

    Livewire::test(CreateDepartment::class)->assertForbidden();
    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])->assertForbidden();
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps a department when a read-only role forges the delete action', function (User $user): void {
    actingAs($user);
    $department = Department::factory()->create();

    Livewire::test(ListDepartments::class)
        ->mountAction(TestAction::make('delete')->table($department))
        ->callMountedAction();

    assertModelExists($department);
})->with([
    'coa_member' => fn (): User => User::factory()->coaMember()->create(),
    'tvp_staff' => fn (): User => User::factory()->tvpStaff()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);
