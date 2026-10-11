<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Filament\Coa\Resources\EventReadOnlyResource as CoaResource;
use App\Features\Events\Filament\Coa\Resources\EventReadOnlyResource\Pages\ListEvents as CoaList;
use App\Features\Events\Filament\Ssg\Pages\SessionCalendarPage;
use App\Features\Events\Filament\Ssg\Resources\EventResource;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\CreateEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\EditEvent;
use App\Features\Events\Filament\Ssg\Resources\EventResource\Pages\ListEvents;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\EntriesRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\PointsTableRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\SessionsRelationManager;
use App\Features\Events\Filament\Ssg\Resources\EventResource\RelationManagers\VolunteerAssignmentsRelationManager;
use App\Features\Events\Filament\Tvp\Resources\EventReadOnlyResource as TvpResource;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use App\Shared\Filament\PanelNavigationGroup;
use Filament\Facades\Filament;
use Filament\Support\Icons\Heroicon;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('gives every case of the policy enums a label, a known colour and an icon', function (): void {
    $colours = ['primary', 'info', 'success', 'warning', 'danger', 'gray'];
    $cases = [...ScoringFormat::cases(), ...TiePolicy::cases(), ...ForfeitPolicy::cases(), ...RoundRule::cases()];

    expect($cases)->toHaveCount(12);

    foreach ($cases as $case) {
        expect($case->getLabel() !== '')->toBeTrue()
            ->and(in_array($case->getColor(), $colours, true))->toBeTrue()
            ->and($case->getIcon())->toBeInstanceOf(Heroicon::class);
    }
});

it('keeps the stored values of the policy enums', function (): void {
    expect(array_map(fn (ScoringFormat $case): string => $case->value, ScoringFormat::cases()))->toBe(['rank_points', 'round_robin', 'rubric'])
        ->and(array_map(fn (TiePolicy $case): string => $case->value, TiePolicy::cases()))->toBe(['average', 'share_higher', 'share_lower'])
        ->and(array_map(fn (ForfeitPolicy $case): string => $case->value, ForfeitPolicy::cases()))->toBe(['close_gap', 'keep_rank'])
        ->and(array_map(fn (RoundRule $case): string => $case->value, RoundRule::cases()))->toBe(['none', 'last_round_only', 'sum_of_round_scores', 'weighted_rounds']);
});

it('puts the events screens in the Events navigation group', function (): void {
    Filament::setCurrentPanel('ssg');

    expect(EventResource::getNavigationGroup())->toBe(PanelNavigationGroup::Events)
        ->and(EventResource::getNavigationSort())->toBe(10)
        ->and(SessionCalendarPage::getNavigationGroup())->toBe(PanelNavigationGroup::Events)
        ->and(SessionCalendarPage::getNavigationSort())->toBe(30)
        ->and(CoaResource::getNavigationGroup())->toBe(PanelNavigationGroup::Events)
        ->and(TvpResource::getNavigationGroup())->toBe(PanelNavigationGroup::Events);
});

it('organises the event form into the identity, scoring policy and release sections', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));

    Livewire::test(CreateEvent::class)
        ->assertFormFieldExists('release_delay_override')
        ->assertFormFieldExists('is_scored')
        ->assertFormFieldExists('is_judged')
        ->assertSeeInOrder(['Identity', 'Scoring policy', 'Release']);
});

it('keeps the locked fields disabled on an event with an approved result', function (): void {
    Filament::setCurrentPanel('ssg');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->locked()->create();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsDisabled('scoring_format')
        ->assertFormFieldIsDisabled('tie_policy')
        ->assertFormFieldIsDisabled('is_scored')
        ->assertSee('Locked: a result is already approved.');
});

it('shows an empty state with a create link on the events list', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));

    Livewire::test(ListEvents::class)
        ->assertSee('No events yet')
        ->assertSee('New event');
});

it('shows an empty state on the read-only events list', function (): void {
    Filament::setCurrentPanel('coa');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::CoaMember));

    Livewire::test(CoaList::class)
        ->assertSee('No events yet')
        ->assertDontSee('New event');
});

it('shows an empty state on the sessions calendar', function (): void {
    Filament::setCurrentPanel('ssg');
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::SsgOfficer));

    Livewire::test(SessionCalendarPage::class)->assertSee('No sessions scheduled');
});

it('shows an empty state on every relation manager of an event', function (string $manager, string $heading): void {
    Filament::setCurrentPanel('ssg');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();

    Livewire::test($manager, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertSee($heading);
})->with([
    'sessions' => [SessionsRelationManager::class, 'No sessions scheduled'],
    'entries' => [EntriesRelationManager::class, 'No entries yet'],
    'points table' => [PointsTableRelationManager::class, 'No points table yet'],
    'volunteers' => [VolunteerAssignmentsRelationManager::class, 'No volunteers assigned'],
]);

it('shows ranks as ordinals with their points', function (): void {
    Filament::setCurrentPanel('ssg');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '7.5')->create();

    Livewire::test(PointsTableRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertSee('1st')
        ->assertSee('2nd')
        ->assertSee('7.5 points');
});

it('shows the session label under the start time in the sessions relation manager', function (): void {
    Filament::setCurrentPanel('ssg');
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::SsgOfficer));
    $event = Event::factory()->forEdition($edition->id)->create();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->labelled('Quarter final')->create();

    Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertSee('Quarter final')
        ->assertSee('Mon 14 Dec 2026, 14:00');
});
