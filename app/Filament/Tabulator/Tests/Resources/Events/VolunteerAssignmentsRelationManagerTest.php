<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Filament\Tabulator\Resources\Events\Pages\ViewEvent;
use App\Filament\Tabulator\Resources\Events\RelationManagers\VolunteerAssignmentsRelationManager;
use App\Shared\Authorization\Role;
use Database\Factories\RoundFactory;
use Database\Factories\UserFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    Support::useEdition(Support::edition());
});

it('lists the volunteers of the event with their names and the primary flag', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne(['name' => 'Vic Reyes', 'username' => 'vic']);
    $dan = UserFactory::new()->volunteer()->createOne(['name' => 'Dan Cruz', 'username' => 'dan']);
    $primary = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->primary()->createOne();
    $regular = VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($dan->id)->createOne();
    $foreign = VolunteerAssignment::factory()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$primary, $regular])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('Vic Reyes (vic)')
        ->assertSee('Dan Cruz (dan)');
});

it('shows an empty state and the assign action on the tabulator event page', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->assertOk()
        ->assertSee('No volunteers assigned')
        ->assertActionVisible(TestAction::make('assignVolunteers')->table());
});

it('opens the volunteers form filled with the current assignments', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->primary()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->mountAction(TestAction::make('assignVolunteers')->table())
        ->assertSchemaStateSet(function (array $state) use ($vic): array {
            $rows = $state['volunteers'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([['user_id' => $vic->id, 'round_ids' => [], 'is_primary' => true]]);

            return [];
        });
});

it('assigns volunteers through the assign action and audits it', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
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
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $gone = UserFactory::new()->volunteer()->inactive()->createOne();
    $staff = UserFactory::new()->tabulator()->createOne();

    foreach ([$gone, $staff] as $user) {
        Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
            ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [['user_id' => $user->id, 'is_primary' => false]]])
            ->assertHasFormErrors();
    }

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('tells the officer about two primary volunteers and changes nothing', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [
            ['user_id' => $vic->id, 'is_primary' => true],
            ['user_id' => $dan->id, 'is_primary' => true],
        ]])
        ->assertNotified('Validation failed');

    expect(VolunteerAssignment::query()->count())->toBe(0);
});

it('keeps the assignments when a role without the right forges the action', function (Role $role): void {
    actingAs(Support::user($role));
    $event = Event::factory()->createOne();
    $vic = UserFactory::new()->volunteer()->createOne();

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [['user_id' => $vic->id, 'is_primary' => true]]])
        ->assertNotified('Forbidden');

    expect(VolunteerAssignment::query()->count())->toBe(0);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
]);

it('assigns one volunteer to two rounds and another to the whole event, and lists what each covers', function (): void {
    actingAs(Support::user(Role::Tabulator));
    $event = Event::factory()->createOne();
    $round1 = RoundFactory::new()->forEvent($event->id)->inSequence(1)->createOne(['name' => 'Round 1']);
    $round2 = RoundFactory::new()->forEvent($event->id)->inSequence(2)->createOne(['name' => 'Round 2']);
    $ana = UserFactory::new()->volunteer()->createOne(['name' => 'Ana Lim', 'username' => 'ana']);
    $ben = UserFactory::new()->volunteer()->createOne(['name' => 'Ben Uy', 'username' => 'ben']);

    $page = Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->callAction(TestAction::make('assignVolunteers')->table(), ['volunteers' => [
            ['user_id' => $ana->id, 'round_ids' => [$round1->id, $round2->id], 'is_primary' => true],
            ['user_id' => $ben->id, 'round_ids' => [], 'is_primary' => false],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Volunteers saved');

    expect(VolunteerAssignment::query()->orderBy('id')->get(['round_id', 'user_id'])->map(fn (VolunteerAssignment $row): array => [$row->round_id, $row->user_id])->all())
        ->toBe([[$round1->id, $ana->id], [$round2->id, $ana->id], [null, $ben->id]]);

    $page->assertSee('Round 1')->assertSee('Round 2')->assertSee('Whole event');

    Livewire::test(VolunteerAssignmentsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => ViewEvent::class])
        ->mountAction(TestAction::make('assignVolunteers')->table())
        ->assertSchemaStateSet(function (array $state) use ($ana, $ben, $round1, $round2): array {
            $rows = $state['volunteers'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([
                ['user_id' => $ana->id, 'round_ids' => [$round1->id, $round2->id], 'is_primary' => true],
                ['user_id' => $ben->id, 'round_ids' => [], 'is_primary' => false],
            ]);

            return [];
        });
});
