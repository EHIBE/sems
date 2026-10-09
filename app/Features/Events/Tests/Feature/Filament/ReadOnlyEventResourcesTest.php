<?php

declare(strict_types=1);

use App\Features\Events\Filament\Coa\Resources\EventReadOnlyResource as CoaResource;
use App\Features\Events\Filament\Coa\Resources\EventReadOnlyResource\Pages\ListEvents as CoaList;
use App\Features\Events\Filament\Coa\Resources\EventReadOnlyResource\Pages\ViewEvent as CoaView;
use App\Features\Events\Filament\Support\EventReadOnlyResourceBase;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource as TvpResource;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource\Pages\ListEvents as TvpList;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource\Pages\ViewEvent as TvpView;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\DepartmentFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('read-only panels', [
    'coa' => ['coa', Role::CoaMember, CoaResource::class, CoaList::class, CoaView::class],
    'tvp' => ['tvp', Role::TvpStaff, TvpResource::class, TvpList::class, TvpView::class],
]);

it('lists the events of the current edition by name', function (string $panel, Role $role, string $resource, string $list): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $volleyball = Event::factory()->forEdition($edition->id)->create(['name' => 'Volleyball']);
    $badminton = Event::factory()->forEdition($edition->id)->create(['name' => 'Badminton']);
    $elsewhere = Event::factory()->forEdition($other->id)->create(['name' => 'Chess']);

    Livewire::test($list)
        ->assertOk()
        ->assertCanSeeTableRecords([$badminton, $volleyball], inOrder: true)
        ->assertCanNotSeeTableRecords([$elsewhere]);
})->with('read-only panels');

it('filters the list by category', function (string $panel, Role $role, string $resource, string $list): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $sports = CategoryFactory::new()->createOne();
    $academic = CategoryFactory::new()->createOne();
    $basketball = Event::factory()->forEdition($edition->id)->inCategory($sports->id)->create();
    $debate = Event::factory()->forEdition($edition->id)->inCategory($academic->id)->create();

    Livewire::test($list)
        ->filterTable('category_id', $sports->id)
        ->assertCanSeeTableRecords([$basketball])
        ->assertCanNotSeeTableRecords([$debate]);
})->with('read-only panels');

it('shows the full event detail on the view page', function (string $panel, Role $role, string $resource, string $list, string $view): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $department = DepartmentFactory::new()->createOne(['code' => 'BC', 'team_name' => 'Red Lions']);
    $volunteer = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes', 'username' => 'vic']);
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->create(['name' => 'Basketball']);
    EventSession::factory()->forEvent($event->id)->atVenue($venue->id)->startingAt('2026-12-14 06:00:00', '2026-12-14 08:00:00')->labelled('Round 1')->create();
    EventEntry::factory()->forEvent($event->id)->forDepartment($department->id)->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '7.5')->create();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->primary()->create();

    Livewire::test($view, ['record' => $event->getRouteKey()])
        ->assertOk()
        ->assertSee('Basketball')
        ->assertSee('Sports')
        ->assertSee('Rank points')
        ->assertSee('Mon 14 Dec 2026 14:00 - 16:00, Covered Area 1 (Round 1)')
        ->assertSee('BC - Red Lions')
        ->assertSee('Rank 1: 10.0 points')
        ->assertSee('Rank 2: 7.5 points')
        ->assertSee('Vic Reyes (vic), primary');
})->with('read-only panels');

it('cannot open an event of another edition', function (string $panel, Role $role, string $resource, string $list, string $view): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($other->id)->create();

    Livewire::test($view, ['record' => $event->getRouteKey()])->assertNotFound();
})->with('read-only panels');

it('encodes event names that contain markup', function (string $panel, Role $role, string $resource, string $list, string $view): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->create(['name' => '<script>alert(1)</script>']);

    Livewire::test($list)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
    Livewire::test($view, ['record' => $event->getRouteKey()])
        ->assertDontSeeHtml('<script>alert(1)</script>');
})->with('read-only panels');

it('offers no way to create, edit or delete an event', function (string $panel, Role $role, string $resource, string $list): void {
    Filament::setCurrentPanel($panel);
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->create();

    /** @var class-string<EventReadOnlyResourceBase> $resourceClass */
    $resourceClass = $resource;
    $pages = array_keys($resourceClass::getPages());

    expect($resourceClass::canViewAny())->toBeTrue()
        ->and($resourceClass::canCreate())->toBeFalse()
        ->and($resourceClass::canEdit($event))->toBeFalse()
        ->and($resourceClass::canDelete($event))->toBeFalse();
    expect($pages)->toBe(['index', 'view']);

    Livewire::test($list)
        ->assertTableActionVisible('view', $event)
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete');
})->with('read-only panels');

it('shows no event to a volunteer', function (): void {
    Filament::setCurrentPanel('coa');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Volunteer));

    expect(CoaResource::canViewAny())->toBeFalse()
        ->and(TvpResource::canViewAny())->toBeFalse();
});
