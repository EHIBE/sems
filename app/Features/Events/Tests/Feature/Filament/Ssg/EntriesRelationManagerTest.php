<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\EntriesRelationManager;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Shared\Authorization\Role;
use Database\Factories\DepartmentFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
});

it('lists the entries of the event with department and label', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $department = DepartmentFactory::new()->createOne(['code' => 'BC', 'name' => 'Business College']);
    $plain = EventEntry::factory()->forEvent($event->id)->forDepartment($department->id)->create();
    $labelled = EventEntry::factory()->forEvent($event->id)->forDepartment($department->id)->labelled('Women')->create();
    $foreign = EventEntry::factory()->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$plain, $labelled])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('BC - Business College')
        ->assertSee('Women');
});

it('opens the entries form filled with the current entries', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $department = DepartmentFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forDepartment($department->id)->labelled('Men')->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->mountAction(TestAction::make('editEntries')->table())
        ->assertSchemaStateSet(function (array $state) use ($department): array {
            $rows = $state['entries'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([['department_id' => $department->id, 'label' => 'Men']]);

            return [];
        });
});

it('saves the edited entries through the save action and audits the change', function (): void {
    $user = Support::user(Role::SsgOfficer);
    actingAs($user);
    $event = Event::factory()->create();
    $first = DepartmentFactory::new()->createOne();
    $second = DepartmentFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forDepartment($first->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [
            ['department_id' => $first->id, 'label' => 'Men'],
            ['department_id' => $first->id, 'label' => 'Women'],
            ['department_id' => $second->id, 'label' => ''],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Entries saved');

    $pairs = EventEntry::query()->where('event_id', $event->id)->get(['id', 'event_id', 'department_id', 'label'])
        ->map(fn (EventEntry $entry): string => $entry->department_id.'/'.($entry->label ?? '-'))
        ->sort()
        ->values()
        ->all();

    expect($pairs)->toBe(collect([$first->id.'/Men', $first->id.'/Women', $second->id.'/-'])->sort()->values()->all());
    expect(Support::audit())->toHaveCount(1);
});

it('tells the officer about a duplicate entry and changes nothing', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $department = DepartmentFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [
            ['department_id' => $department->id, 'label' => ''],
            ['department_id' => $department->id, 'label' => ''],
        ]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->count())->toBe(0);
});

it('tells the officer that an approved event keeps its entries', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->locked()->create();
    $department = DepartmentFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['department_id' => $department->id, 'label' => '']]])
        ->assertNotified('Locked by an approved result');

    expect(EventEntry::query()->count())->toBe(0);
});

it('tells the officer an entry cannot be removed once the event has results and keeps all entries', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $kept = DepartmentFactory::new()->createOne();
    $removed = DepartmentFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forDepartment($kept->id)->create();
    EventEntry::factory()->forEvent($event->id)->forDepartment($removed->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['department_id' => $kept->id, 'label' => '']]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(2);
});

it('tells the officer an entry cannot be added once the event has results and keeps the entries', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $first = DepartmentFactory::new()->createOne();
    $second = DepartmentFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forDepartment($first->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['department_id' => $first->id, 'label' => ''], ['department_id' => $second->id, 'label' => '']]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('keeps the entries when a read-only role forges the action', function (Role $role): void {
    actingAs(Support::user($role));
    $event = Event::factory()->create();
    $department = DepartmentFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['department_id' => $department->id, 'label' => '']]])
        ->assertNotified('Forbidden');

    expect(EventEntry::query()->count())->toBe(0);
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);
