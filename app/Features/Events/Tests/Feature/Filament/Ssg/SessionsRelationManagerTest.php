<?php

declare(strict_types=1);

use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\SessionsRelationManager;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Database\Factories\VenueFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertSoftDeleted;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
});

it('lists the sessions of the event with the venue name', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $other = Event::factory()->create();
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $first = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->atVenue($venue->id)->labelled('Round 1')->create();
    $second = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-15 06:00:00')->create();
    $foreign = EventSession::factory()->forEvent($other->id)->create();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$first, $second], inOrder: true)
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('Covered Area 1')
        ->assertSee('14:00');
});

it('adds a session through the save action, reading the times in Manila and storing UTC, and audits it', function (): void {
    $user = Support::user(Role::SsgOfficer);
    actingAs($user);
    $event = Event::factory()->create();
    $venue = VenueFactory::new()->createOne();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('create')->table(), [
            'venue_id' => $venue->id,
            'starts_at' => '2026-12-14 14:00:00',
            'ends_at' => '2026-12-14 16:00:00',
            'label' => 'Round 1',
            'day_number' => '1',
        ])
        ->assertHasNoFormErrors();

    assertDatabaseHas('event_sessions', ['event_id' => $event->id, 'venue_id' => $venue->id, 'label' => 'Round 1']);
    expect(EventSession::query()->sole()->starts_at->utc()->format('Y-m-d H:i:s'))->toBe('2026-12-14 06:00:00');

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->toActorData()->id)
        ->and($audit[0]['subject_type'])->toBe('event_session');
});

it('requires a start time and rejects an end that is not after the start', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('create')->table(), ['starts_at' => null])
        ->assertHasFormErrors(['starts_at' => 'required']);

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('create')->table(), ['starts_at' => '2026-12-14 14:00:00', 'ends_at' => '2026-12-14 13:00:00'])
        ->assertHasFormErrors(['ends_at']);

    assertDatabaseCount('event_sessions', 0);
});

it('reschedules a session when its venue or time is edited and announces the change', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();
    $venue = VenueFactory::new()->createOne();
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('edit')->table($session), [
            'venue_id' => $venue->id,
            'starts_at' => '2026-12-14 15:00:00',
            'label' => 'Semi-finals',
        ])
        ->assertHasNoFormErrors();

    $changed = EventSession::query()->findOrFail($session->id);

    expect($changed->venue_id)->toBe($venue->id)
        ->and($changed->starts_at->utc()->format('H:i'))->toBe('07:00')
        ->and($changed->label)->toBe('Semi-finals')
        ->and($announced)->toHaveCount(1);
    assertDatabaseCount('schedule_changes', 1);
});

it('deletes a session through the delete action', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->create();
    $session = EventSession::factory()->forEvent($event->id)->create();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('delete')->table($session));

    assertSoftDeleted('event_sessions', ['id' => $session->id]);
});

it('tells the officer a session of an approved event cannot be deleted', function (): void {
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->locked()->create();
    $session = EventSession::factory()->forEvent($event->id)->create();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('delete')->table($session))
        ->assertNotified('Validation failed');

    expect(EventSession::query()->find($session->id))->not->toBeNull();
});

it('keeps the sessions when a read-only role forges the actions', function (Role $role): void {
    actingAs(Support::user($role));
    $event = Event::factory()->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    $component = Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class]);

    $component->mountAction(TestAction::make('delete')->table($session))->callMountedAction();
    $component->mountAction(TestAction::make('edit')->table($session))->callMountedAction();

    expect(EventSession::query()->find($session->id))->not->toBeNull()
        ->and(EventSession::query()->findOrFail($session->id)->starts_at->utc()->format('H:i'))->toBe('06:00');
    assertDatabaseCount('schedule_changes', 0);
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);
