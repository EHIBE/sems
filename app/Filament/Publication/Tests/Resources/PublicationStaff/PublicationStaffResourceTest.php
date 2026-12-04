<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Models\PublicationStaff;
use App\Features\Coverage\Tests\Support\AuditLogReader;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Filament\Publication\Resources\PublicationStaff\Pages\ManagePublicationStaff;
use App\Filament\Publication\Resources\PublicationStaff\PublicationStaffResource;
use Database\Factories\PublicationStaffFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    Filament::setCurrentPanel('publication');
});

it('lets publication create staff in a modal and audits it', function (): void {
    $editionId = CoverageWorld::edition();
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->callAction('create', ['name' => ' Ana Reyes ', 'role' => 'photojournalist'])
        ->assertHasNoFormErrors();

    assertDatabaseHas('publication_staff', ['edition_id' => $editionId, 'name' => 'Ana Reyes', 'role' => 'photojournalist']);
    expect(AuditLogReader::all()[0]['action'])->toBe('publication_staff.created');
});

it('validates the name length', function (): void {
    $editionId = CoverageWorld::edition();
    PublicationStaffFactory::new()->forEdition($editionId)->createOne(['name' => 'Ana Reyes']);
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->callAction('create', ['name' => 'A', 'role' => 'writer'])
        ->assertHasFormErrors(['name']);

    assertDatabaseCount('publication_staff', 1);
});

it('shows a duplicate as a notification', function (): void {
    $editionId = CoverageWorld::edition();
    PublicationStaffFactory::new()->forEdition($editionId)->createOne(['name' => 'Ana Reyes']);
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->callAction('create', ['name' => 'Ana Reyes', 'role' => 'writer'])
        ->assertNotified('Validation failed');

    assertDatabaseCount('publication_staff', 1);
});

it('edits, deactivates and reactivates a staff member', function (): void {
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne(['name' => 'Ana Reyes']);
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->callAction(TestAction::make('edit')->table($staff), ['name' => 'Ana Cruz', 'role' => 'writer'])
        ->assertHasNoFormErrors()
        ->assertActionVisible(TestAction::make('deactivate')->table($staff))
        ->assertActionHidden(TestAction::make('reactivate')->table($staff))
        ->callAction(TestAction::make('deactivate')->table($staff))
        ->filterTable('is_active', false)
        ->assertActionVisible(TestAction::make('reactivate')->table($staff))
        ->callAction(TestAction::make('reactivate')->table($staff));

    assertDatabaseHas('publication_staff', ['id' => $staff->id, 'name' => 'Ana Cruz', 'is_active' => true]);
    expect(array_column(AuditLogReader::all(), 'action'))->toBe(['publication_staff.updated', 'publication_staff.deactivated', 'publication_staff.reactivated']);
});

it('has no delete action and no bulk actions', function (): void {
    $staff = PublicationStaffFactory::new()->forEdition(CoverageWorld::edition())->createOne();
    actingAs(User::factory()->publication()->create());

    $livewire = Livewire::test(ManagePublicationStaff::class)->instance();
    assert($livewire instanceof HasTable);
    $table = $livewire->getTable();

    expect($table->getBulkActions())->toBe([]);
    expect(PublicationStaffResource::canDelete($staff))->toBeFalse();
});

it('filters by role and by active state', function (): void {
    $editionId = CoverageWorld::edition();
    $writer = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne();
    $photo = PublicationStaffFactory::new()->forEdition($editionId)->photojournalist()->createOne();
    $inactive = PublicationStaffFactory::new()->forEdition($editionId)->inactive()->createOne();
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->assertCanSeeTableRecords([$writer, $photo])
        ->assertCanNotSeeTableRecords([$inactive])
        ->filterTable('role', 'writer')
        ->assertCanSeeTableRecords([$writer])
        ->assertCanNotSeeTableRecords([$photo])
        ->removeTableFilter('role')
        ->filterTable('is_active', false)
        ->assertCanSeeTableRecords([$inactive]);
});

it('shows only the staff of the current edition', function (): void {
    CoverageWorld::edition();
    $other = PublicationStaffFactory::new()->createOne();
    actingAs(User::factory()->publication()->create());

    Livewire::test(ManagePublicationStaff::class)->assertCanNotSeeTableRecords([$other]);
});

it('lets admin read but hides every write action, and a forged call changes nothing', function (): void {
    CoverageWorld::edition();
    actingAs(User::factory()->admin()->create());

    Livewire::test(ManagePublicationStaff::class)
        ->assertOk()
        ->assertActionHidden('create')
        ->call('mountAction', 'create')
        ->set('mountedActions.0.data.name', 'Forged')
        ->set('mountedActions.0.data.role', 'writer')
        ->call('callMountedAction');

    assertDatabaseCount('publication_staff', 0);
});

it('forbids SSG and COA at the page level', function (User $user): void {
    CoverageWorld::edition();
    actingAs($user);

    Livewire::test(ManagePublicationStaff::class)->assertForbidden();
    expect(PublicationStaff::query()->count())->toBe(0);
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
]);
