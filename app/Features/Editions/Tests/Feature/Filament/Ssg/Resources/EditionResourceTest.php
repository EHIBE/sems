<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\EditionCloseGuard;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\CreateEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\EditEdition;
use App\Features\Editions\Filament\Ssg\Resources\EditionResource\Pages\ListEditions;
use App\Features\Editions\Models\Edition;
use App\Features\Editions\Tests\Support\AuditLogReader;
use App\Features\Editions\Tests\Support\FixedCloseGuard;
use App\Features\Editions\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists editions of both types, newest start first', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $older = Edition::factory()->createOne(['starts_on' => '2025-12-01', 'ends_on' => '2025-12-08', 'year' => 2025]);
    $rehearsal = Edition::factory()->rehearsal()->createOne(['starts_on' => '2026-11-28', 'ends_on' => '2026-12-05']);
    $real = Edition::factory()->real()->createOne(['starts_on' => '2026-12-12']);

    Livewire::test(ListEditions::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$real, $rehearsal, $older], inOrder: true);
});

it('filters the list down to rehearsal editions with the type filter', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $real = Edition::factory()->real()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->createOne();

    Livewire::test(ListEditions::class)
        ->filterTable('kind', 'rehearsal')
        ->assertCanSeeTableRecords([$rehearsal])
        ->assertCanNotSeeTableRecords([$real]);
});

it('filters the list by status', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $draft = Edition::factory()->draft()->createOne();
    $closed = Edition::factory()->closed()->createOne();

    Livewire::test(ListEditions::class)
        ->filterTable('status', 'closed')
        ->assertCanSeeTableRecords([$closed])
        ->assertCanNotSeeTableRecords([$draft]);
});

it('encodes edition names that contain markup', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    Edition::factory()->createOne(['name' => '<script>alert(1)</script>']);

    Livewire::test(ListEditions::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('creates a real draft edition through the save action and audits it', function (): void {
    $user = Users::with(Role::SsgOfficer);
    actingAs($user);

    Livewire::test(CreateEdition::class)
        ->fillForm([
            'name' => 'Intramurals 2026',
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'release_delay_minutes' => 90,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('editions', [
        'name' => 'Intramurals 2026',
        'year' => 2026,
        'starts_on' => '2026-12-12',
        'ends_on' => '2026-12-19',
        'kind' => 'real',
        'status' => 'draft',
        'release_delay_minutes' => 90,
    ]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['reason'])->toBe('created')
        ->and($audit[0]['before'])->toBeNull();
});

it('starts the create form with the default release delay', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)->assertFormSet(['release_delay_minutes' => 120]);
});

it('keeps a real edition real even when a forged kind is posted with the create form', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)
        ->fillForm([
            'name' => 'Intramurals 2026',
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'release_delay_minutes' => 120,
        ])
        ->set('data.kind', 'rehearsal')
        ->set('data.status', 'active')
        ->call('create');

    assertDatabaseHas('editions', ['name' => 'Intramurals 2026', 'kind' => 'real', 'status' => 'draft']);
});

it('shows a required error for every empty edition field', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)
        ->fillForm(['name' => '', 'year' => '', 'starts_on' => null, 'ends_on' => null, 'release_delay_minutes' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'year' => 'required', 'starts_on' => 'required', 'ends_on' => 'required', 'release_delay_minutes' => 'required']);

    assertDatabaseCount('editions', 0);
});

it('rejects an edition that ends before it starts', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)
        ->fillForm([
            'name' => 'Intramurals 2026',
            'year' => 2026,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-11',
            'release_delay_minutes' => 120,
        ])
        ->call('create')
        ->assertHasFormErrors(['ends_on' => 'after_or_equal']);

    assertDatabaseCount('editions', 0);
});

it('rejects a release delay or a year outside the stored range', function (int|string $delay, int|string $year, string $field): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(CreateEdition::class)
        ->fillForm([
            'name' => 'Intramurals 2026',
            'year' => $year,
            'starts_on' => '2026-12-12',
            'ends_on' => '2026-12-19',
            'release_delay_minutes' => $delay,
        ])
        ->call('create')
        ->assertHasFormErrors([$field]);

    assertDatabaseCount('editions', 0);
})->with([
    'negative delay' => [-1, 2026, 'release_delay_minutes'],
    'delay above the stored range' => [65536, 2026, 'release_delay_minutes'],
    'delay that is not a number' => ['soon', 2026, 'release_delay_minutes'],
    'three digit year' => [120, 999, 'year'],
    'five digit year' => [120, 10000, 'year'],
]);

it('shows the stored values and the kind and status on the edit form', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->rehearsal()->active()->createOne(['name' => 'Training run', 'release_delay_minutes' => 30]);

    Livewire::test(EditEdition::class, ['record' => $edition->getRouteKey()])
        ->assertFormSet(['name' => 'Training run', 'year' => 2026, 'release_delay_minutes' => 30])
        ->assertSee('Rehearsal edition, active.');
});

it('edits an edition through the save action and audits the change', function (): void {
    $user = Users::with(Role::SsgOfficer);
    actingAs($user);
    $edition = Edition::factory()->createOne(['release_delay_minutes' => 120]);

    Livewire::test(EditEdition::class, ['record' => $edition->getRouteKey()])
        ->fillForm(['release_delay_minutes' => 45])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('editions', ['id' => $edition->id, 'release_delay_minutes' => 45]);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['subject_id'])->toBe($edition->id)
        ->and($audit[0]['before'])->toBe(['release_delay_minutes' => 120])
        ->and($audit[0]['after'])->toBe(['release_delay_minutes' => 45]);
});

it('keeps the kind and the status of an edition when a forged value is posted with the edit form', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->real()->draft()->createOne(['name' => 'Original']);

    Livewire::test(EditEdition::class, ['record' => $edition->getRouteKey()])
        ->fillForm(['name' => 'Renamed'])
        ->set('data.kind', 'rehearsal')
        ->set('data.status', 'active')
        ->call('save');

    assertDatabaseHas('editions', ['id' => $edition->id, 'name' => 'Renamed', 'kind' => 'real', 'status' => 'draft']);
});

it('creates a rehearsal edition from the list page and audits it', function (): void {
    $user = Users::with(Role::SsgOfficer);
    actingAs($user);

    Livewire::test(ListEditions::class)
        ->callAction('createRehearsal', [
            'name' => 'Training run',
            'year' => 2026,
            'starts_on' => '2026-11-28',
            'ends_on' => '2026-12-05',
            'release_delay_minutes' => 120,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('Rehearsal edition created');

    assertDatabaseHas('editions', ['name' => 'Training run', 'kind' => 'rehearsal', 'status' => 'draft']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier())
        ->and($audit[0]['reason'])->toBe('created');
});

it('validates the rehearsal edition form before it reaches the action', function (): void {
    actingAs(Users::with(Role::SsgOfficer));

    Livewire::test(ListEditions::class)
        ->callAction('createRehearsal', [
            'name' => '',
            'year' => 2026,
            'starts_on' => '2026-12-05',
            'ends_on' => '2026-11-28',
            'release_delay_minutes' => 120,
        ])
        ->assertHasFormErrors(['name' => 'required', 'ends_on' => 'after_or_equal']);

    assertDatabaseCount('editions', 0);
});

it('lets a JPG admin create a rehearsal edition too', function (): void {
    actingAs(Users::with(Role::JpgAdmin));

    Livewire::test(ListEditions::class)
        ->callAction('createRehearsal', [
            'name' => 'Support run',
            'year' => 2026,
            'starts_on' => '2026-11-28',
            'ends_on' => '2026-12-05',
            'release_delay_minutes' => 120,
        ])
        ->assertNotified('Rehearsal edition created');

    assertDatabaseHas('editions', ['name' => 'Support run', 'kind' => 'rehearsal']);
});

it('activates a draft edition from the table and audits it', function (): void {
    $user = Users::with(Role::SsgOfficer);
    actingAs($user);
    $edition = Edition::factory()->real()->draft()->createOne();

    Livewire::test(ListEditions::class)
        ->callTableAction('activate', $edition)
        ->assertNotified('Edition activated');

    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['reason'])->toBe('activated')
        ->and($audit[0]['actor_id'])->toBe($user->getAuthIdentifier());
});

it('tells the officer a second real edition cannot be activated and changes nothing', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $running = Edition::factory()->real()->active()->createOne();
    $next = Edition::factory()->real()->draft()->createOne();

    Livewire::test(ListEditions::class)
        ->callTableAction('activate', $next)
        ->assertNotified('Version conflict');

    assertDatabaseHas('editions', ['id' => $next->id, 'status' => 'draft']);
    assertDatabaseHas('editions', ['id' => $running->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([]);
});

it('closes an active edition from the table and audits it', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->real()->active()->createOne();

    Livewire::test(ListEditions::class)
        ->callTableAction('close', $edition)
        ->assertNotified('Edition closed');

    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'closed']);
    expect(AuditLogReader::all()[0]['reason'])->toBe('closed');
});

it('tells the officer a real edition with approved results waiting for release cannot be closed and keeps it active', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    app()->instance(EditionCloseGuard::class, new FixedCloseGuard(2));
    $edition = Edition::factory()->real()->active()->createOne();

    Livewire::test(ListEditions::class)
        ->callTableAction('close', $edition)
        ->assertNotified(Notification::make()
            ->danger()
            ->title('Version conflict')
            ->body('2 approved results are waiting for release, close the edition after they are published.'));

    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'active']);
    expect(AuditLogReader::all())->toBe([]);
});

it('shows the waiting results in the close confirmation of a real edition and nothing for a rehearsal edition', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    app()->instance(EditionCloseGuard::class, new FixedCloseGuard(2));
    $real = Edition::factory()->real()->active()->createOne();
    $rehearsal = Edition::factory()->rehearsal()->active()->createOne();

    $realDescription = EditionResource::makeCloseAction()->record($real)->getModalDescription();
    $rehearsalDescription = EditionResource::makeCloseAction()->record($rehearsal)->getModalDescription();

    expect($realDescription)->toBe('Closing an edition stops new releases. Its last published standings stay visible. 2 approved results are waiting for release, close the edition after they are published.')
        ->and($rehearsalDescription)->toBe('Closing an edition stops new releases. Its last published standings stay visible.');
});

it('keeps the plain close confirmation of a real edition when nothing waits for release', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    app()->instance(EditionCloseGuard::class, new FixedCloseGuard(0));
    $real = Edition::factory()->real()->active()->createOne();

    $description = EditionResource::makeCloseAction()->record($real)->getModalDescription();

    expect($description)->toBe('Closing an edition stops new releases. Its last published standings stay visible.');
});

it('offers activate only for editions that are not active and close only for editions that are not closed', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $draft = Edition::factory()->draft()->createOne();
    $active = Edition::factory()->rehearsal()->active()->createOne();
    $closed = Edition::factory()->closed()->createOne();

    Livewire::test(ListEditions::class)
        ->assertTableActionVisible('activate', $draft)
        ->assertTableActionVisible('close', $draft)
        ->assertTableActionHidden('activate', $active)
        ->assertTableActionVisible('close', $active)
        ->assertTableActionVisible('activate', $closed)
        ->assertTableActionHidden('close', $closed);
});

it('offers no delete action for any edition', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    $edition = Edition::factory()->createOne();

    Livewire::test(ListEditions::class)->assertTableActionDoesNotExist('delete');

    expect(EditionResource::canDelete($edition))->toBeFalse();
});

it('lets every staff role open the list and only SSG officers and JPG admins create', function (Role $role, bool $canView, bool $canCreate): void {
    actingAs(Users::with($role));

    expect(EditionResource::canViewAny())->toBe($canView)
        ->and(EditionResource::canCreate())->toBe($canCreate);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true, true],
    'jpg_admin' => [Role::JpgAdmin, true, true],
    'coa_member' => [Role::CoaMember, true, false],
    'tvp_staff' => [Role::TvpStaff, true, false],
    'volunteer' => [Role::Volunteer, false, false],
]);

it('shows read-only roles the list without any edition or rehearsal action', function (Role $role): void {
    actingAs(Users::with($role));
    $edition = Edition::factory()->draft()->createOne();

    Livewire::test(ListEditions::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$edition])
        ->assertTableActionHidden('edit', $edition)
        ->assertTableActionHidden('activate', $edition)
        ->assertTableActionHidden('close', $edition)
        ->assertActionHidden('createRehearsal');
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);

it('forbids read-only roles from opening the create and edit pages', function (Role $role): void {
    actingAs(Users::with($role));
    $edition = Edition::factory()->createOne();

    Livewire::test(CreateEdition::class)->assertForbidden();
    Livewire::test(EditEdition::class, ['record' => $edition->getRouteKey()])->assertForbidden();
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('keeps an edition unchanged when a read-only role forges the activate action', function (Role $role): void {
    actingAs(Users::with($role));
    $edition = Edition::factory()->draft()->createOne();

    Livewire::test(ListEditions::class)
        ->mountAction(TestAction::make('activate')->table($edition))
        ->callMountedAction();

    assertDatabaseHas('editions', ['id' => $edition->id, 'status' => 'draft']);
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);

it('creates no rehearsal edition when a read-only role forges the rehearsal action', function (Role $role): void {
    actingAs(Users::with($role));

    Livewire::test(ListEditions::class)
        ->mountAction('createRehearsal')
        ->callMountedAction();

    assertDatabaseCount('editions', 0);
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);

it('forbids volunteers from opening the edition list', function (): void {
    actingAs(Users::with(Role::Volunteer));

    Livewire::test(ListEditions::class)->assertForbidden();
});

it('serves the edition list at the panel url to the SSG officer', function (): void {
    actingAs(Users::with(Role::SsgOfficer));
    get('/ssg/editions')->assertOk();
});

it('answers every other panel role with 403 at the SSG panel door', function (Role $role): void {
    actingAs(Users::with($role));

    get('/ssg/editions')->assertForbidden();
})->with([Role::JpgAdmin, Role::CoaMember, Role::TvpStaff, Role::Volunteer]);

it('sends a guest to the SSG panel login', function (): void {
    get('/ssg/editions')->assertRedirect('/ssg/login');
});
