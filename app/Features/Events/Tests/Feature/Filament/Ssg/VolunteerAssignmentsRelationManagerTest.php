<?php

declare(strict_types=1);

use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\VolunteerAssignmentsRelationManager;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
});

it('lists the volunteers of the event with their names and the primary flag', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes', 'username' => 'vic']);
    $dan = UserFactory::new()->volunteer()->createOne(['name' => 'Dan Cruz', 'username' => 'dan']);
    $primary = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->primary()->create();
    $regular = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($dan->id)->create();
    $foreign = VolunteerAssignment::factory()->create();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$primary, $regular])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('Vic Reyes (vic)')
        ->assertSee('Dan Cruz (dan)');
});

it('opens the volunteers form filled with the current assignments', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->primary()->create();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->mountAction(TestAction::make('assignVolunteers')->table())
        ->assertSchemaStateSet(function (array $state) use ($vic): array {
            $rows = $state['volunteers'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([['user_id' => $vic->id, 'is_primary' => true]]);

            return [];
        });
});

it('assigns volunteers through the assign action and audits it', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [
            ['user_id' => $vic->id, 'is_primary' => true],
            ['user_id' => $dan->id, 'is_primary' => false],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Volunteers saved');

    expect(VolunteerAssignment::query()->where('event_id', $event->id)->where('is_primary', true)->pluck('user_id')->all())->toBe([$vic->id])
        ->and(VolunteerAssignment::query()->where('event_id', $event->id)->count())->toBe(2);
    expect(Support::audit())->toHaveCount(1);
});

it('does not offer a deactivated volunteer or a staff account and refuses them', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $gone = UserFactory::new()->volunteer()->inactive()->createOne();
    $staff = UserFactory::new()->coaMember()->createOne();

    foreach ([$gone, $staff] as $user) {
        Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
            ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [['user_id' => $user->id, 'is_primary' => false]]])
            ->assertHasFormErrors();
    }

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('tells the officer about two primary volunteers and changes nothing', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [
            ['user_id' => $vic->id, 'is_primary' => true],
            ['user_id' => $dan->id, 'is_primary' => true],
        ]])
        ->assertNotified('Validation failed');

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('keeps the assignments when a role without the right forges the action', function (Role $role): void {
    actingAs(Support::user($role));
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [['user_id' => $vic->id, 'is_primary' => true]]])
        ->assertNotified('Forbidden');

    expect(VolunteerAssignment::query()->count())->toBe(0);
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);
