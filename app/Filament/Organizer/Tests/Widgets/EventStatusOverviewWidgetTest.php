<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeCurrentEdition;
use App\Filament\Organizer\Widgets\EventStatusOverviewWidget;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Support::freezeClock('2026-12-14 04:00:00');
});

it("counts the events of the current edition, the approved and locked ones and today's schedule", function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));

    $plain = Event::factory()->forEdition($edition->id)->create();
    $approved = Event::factory()->forEdition($edition->id)->create();
    $approved->forceFill(['official_version_id' => Support::resultVersion($approved->id)])->save();
    $locked = Event::factory()->forEdition($edition->id)->locked()->create();
    $deleted = Event::factory()->forEdition($edition->id)->create();
    $deleted->delete();

    $elsewhere = Event::factory()->forEdition($other->id)->locked()->create();

    EventSession::factory()->forEvent($plain->id)->startingAt('2026-12-14 06:00:00')->create();
    EventSession::factory()->forEvent($plain->id)->startingAt('2026-12-14 08:00:00')->create();
    EventSession::factory()->forEvent($approved->id)->startingAt('2026-12-13 16:30:00')->create();
    EventSession::factory()->forEvent($locked->id)->startingAt('2026-12-13 15:00:00')->create();
    EventSession::factory()->forEvent($locked->id)->startingAt('2026-12-14 16:00:00')->create();
    EventSession::factory()->forEvent($elsewhere->id)->startingAt('2026-12-14 06:00:00')->create();

    Livewire::test(EventStatusOverviewWidget::class)
        ->assertOk()
        ->assertSee('Event status')
        ->assertDontSee('(Rehearsal)')
        ->assertSeeInOrder(['Scheduled today', '2', 'Events', '3', 'Results approved', '2', 'Locked', '1']);
});

it('links the tiles to the events list', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));

    Livewire::test(EventStatusOverviewWidget::class)
        ->assertSeeHtml('href="'.route('filament.organizer.resources.events.index').'"');
});

it('shows the figures of a rehearsal edition without a heading suffix', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    Event::factory()->forEdition($edition->id)->count(2)->create();

    Livewire::test(EventStatusOverviewWidget::class)
        ->assertSee('Event status')->assertDontSee('(Rehearsal)')
        ->assertDontSee('Rehearsal edition.')
        ->assertSeeInOrder(['Events', '2']);
});

it('shows an empty state when there is no current edition', function (): void {
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));
    actingAs(Support::user(Role::Organizer));

    Livewire::test(EventStatusOverviewWidget::class)
        ->assertOk()
        ->assertSee('No current edition is selected')
        ->assertDontSee('Results approved');
});

it('shows zeros for an edition without events', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));

    Livewire::test(EventStatusOverviewWidget::class)
        ->assertOk()
        ->assertSee('No events yet')
        ->assertSee('Nothing on the schedule today');
});

it('is hidden from every role that may not read events', function (Role $role): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    actingAs(Support::user($role));

    expect(EventStatusOverviewWidget::canView())->toBeFalse();

    Livewire::test(EventStatusOverviewWidget::class)->assertForbidden();
})->with([
    'volunteer' => [Role::Volunteer],
]);

it('is visible to every staff role', function (Role $role): void {
    actingAs(Support::user($role));

    expect(EventStatusOverviewWidget::canView())->toBeTrue();
})->with([
    'admin admin' => [Role::Admin],
    'organizer' => [Role::Organizer],
    'tabulator' => [Role::Tabulator],
    'publication staff' => [Role::Publication],
]);

it('does not poll and sits right after the awaiting results', function (): void {
    expect(EventStatusOverviewWidget::getSort())->toBe(10);

    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));

    Livewire::test(EventStatusOverviewWidget::class)->assertDontSeeHtml('wire:poll');
});
