<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Filament\Ssg\Pages\SessionCalendarPage;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\ScheduleChange;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeCurrentEdition;
use App\Shared\Authorization\Role;
use Database\Factories\VenueFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Event as EventFacade;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    Filament::setCurrentPanel('ssg');
});

it('lists the sessions of the current edition in time order with local times', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $event = Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    $late = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-15 06:00:00')->create();
    $early = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00', '2026-12-14 08:00:00')->atVenue($venue->id)->labelled('Round 1')->create();
    $foreign = EventSession::factory()->forEvent(Event::factory()->forEdition($other->id)->create()->id)->create();
    $deleted = EventSession::factory()->forEvent($event->id)->create();
    $deleted->delete();

    Livewire::test(SessionCalendarPage::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$early, $late], inOrder: true)
        ->assertCanNotSeeTableRecords([$foreign, $deleted])
        ->assertSee('Basketball')
        ->assertSee('Covered Area 1')
        ->assertSee('14:00 - 16:00')
        ->assertSee('Round 1');
});

it('hides the sessions of events that were deleted', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->create();
    $event->delete();

    Livewire::test(SessionCalendarPage::class)->assertCanNotSeeTableRecords([$session]);
});

it('lists nothing when no edition is current', function (): void {
    Support::edition();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));
    actingAs(Support::user(Role::SsgOfficer));
    $session = EventSession::factory()->create();

    Livewire::test(SessionCalendarPage::class)->assertCanNotSeeTableRecords([$session]);
});

it('filters the sessions by venue and by day in Manila time', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $field = VenueFactory::new()->createOne(['name' => 'Open Field']);
    $court = VenueFactory::new()->createOne(['name' => 'Takraw Court']);
    $event = Event::factory()->forEdition($edition->id)->create();
    $onField = EventSession::factory()->forEvent($event->id)->atVenue($field->id)->startingAt('2026-12-14 06:00:00')->create();
    $onCourt = EventSession::factory()->forEvent($event->id)->atVenue($court->id)->startingAt('2026-12-14 06:00:00')->create();
    $earlyMorning = EventSession::factory()->forEvent($event->id)->atVenue($field->id)->startingAt('2026-12-14 17:00:00')->create();

    Livewire::test(SessionCalendarPage::class)
        ->filterTable('venue_id', $field->id)
        ->assertCanSeeTableRecords([$onField, $earlyMorning])
        ->assertCanNotSeeTableRecords([$onCourt]);

    Livewire::test(SessionCalendarPage::class)
        ->filterTable('day', ['day' => '2026-12-15'])
        ->assertCanSeeTableRecords([$earlyMorning])
        ->assertCanNotSeeTableRecords([$onField, $onCourt]);
});

it('reschedules a session through the reschedule action, logs it and announces it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $user = Support::user(Role::SsgOfficer);
    actingAs($user);
    $venue = VenueFactory::new()->createOne(['name' => 'Open Field']);
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();
    $announced = [];
    EventFacade::listen(ScheduleChanged::class, function (ScheduleChanged $changed) use (&$announced): void {
        $announced[] = $changed;
    });

    Livewire::test(SessionCalendarPage::class)
        ->callAction(TestAction::make('reschedule')->table($session), [
            'venue_id' => $venue->id,
            'starts_at' => '2026-12-14 16:30:00',
            'ends_at' => null,
            'reason' => 'Rain',
        ])
        ->assertHasNoFormErrors()
        ->assertNotified('Session rescheduled');

    $changed = EventSession::query()->findOrFail($session->id);

    expect($changed->venue_id)->toBe($venue->id)
        ->and($changed->starts_at->utc()->format('H:i'))->toBe('08:30')
        ->and(ScheduleChange::query()->sole()->changed_by)->toBe($user->toActorData()->id)
        ->and($announced)->toHaveCount(1);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.rescheduled')
        ->and($audit[0]['reason'])->toBe('Rain');
});

it('opens the reschedule form with the current placement', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $venue = VenueFactory::new()->createOne();
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->atVenue($venue->id)->startingAt('2026-12-14 06:00:00')->create();

    Livewire::test(SessionCalendarPage::class)
        ->mountAction(TestAction::make('reschedule')->table($session))
        ->assertSchemaStateSet(['venue_id' => $venue->id]);
});

it('requires a start time and an end after the start', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    Livewire::test(SessionCalendarPage::class)
        ->callAction(TestAction::make('reschedule')->table($session), ['starts_at' => null])
        ->assertHasFormErrors(['starts_at' => 'required']);

    Livewire::test(SessionCalendarPage::class)
        ->callAction(TestAction::make('reschedule')->table($session), ['starts_at' => '2026-12-14 16:00:00', 'ends_at' => '2026-12-14 15:00:00'])
        ->assertHasFormErrors(['ends_at']);

    assertDatabaseCount('schedule_changes', 0);
});

it('does not log a change when the placement stays the same', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    Livewire::test(SessionCalendarPage::class)
        ->callAction(TestAction::make('reschedule')->table($session), ['starts_at' => '2026-12-14 14:00:00']);

    assertDatabaseCount('schedule_changes', 0);
});

it('lets only roles with the viewing right open the page', function (Role $role, bool $allowed): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user($role));

    expect(SessionCalendarPage::canAccess())->toBe($allowed);
})->with([
    'ssg_officer' => [Role::SsgOfficer, true],
    'jpg_admin' => [Role::JpgAdmin, true],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('keeps the schedule when a role without the right forges the reschedule action', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->create();
    $session = EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->create();

    Livewire::test(SessionCalendarPage::class)
        ->callAction(TestAction::make('reschedule')->table($session), ['starts_at' => '2026-12-14 18:00:00'])
        ->assertNotified('Forbidden');

    expect(EventSession::query()->findOrFail($session->id)->starts_at->utc()->format('H:i'))->toBe('06:00');
    assertDatabaseCount('schedule_changes', 0);
})->with([
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
]);
