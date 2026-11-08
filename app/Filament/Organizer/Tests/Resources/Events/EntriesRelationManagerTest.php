<?php

declare(strict_types=1);

use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\RelationManagers\EntriesRelationManager;
use App\Shared\Authorization\Role;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
    Support::useEdition(Support::edition());
});

it('lists the entries of the event with team and label', function (): void {
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne(['code' => 'BC', 'name' => 'Business College']);
    $plain = EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
    $labelled = EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->labelled('Women')->create();
    $foreign = EventEntry::factory()->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->assertOk()
        ->assertCanSeeTableRecords([$plain, $labelled])
        ->assertCanNotSeeTableRecords([$foreign])
        ->assertSee('BC - Business College')
        ->assertSee('Women');
});

it('opens the entries form filled with the current entries', function (): void {
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->labelled('Men')->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->mountAction(TestAction::make('editEntries')->table())
        ->assertSchemaStateSet(function (array $state) use ($team): array {
            $rows = $state['entries'] ?? [];

            expect(is_array($rows) ? array_values($rows) : null)->toEqual([['team_id' => $team->id, 'label' => 'Men']]);

            return [];
        });
});

it('saves the edited entries through the save action and audits the change', function (): void {
    $user = Support::user(Role::Organizer);
    actingAs($user);
    $event = Event::factory()->create();
    $first = TeamFactory::new()->createOne();
    $second = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($first->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [
            ['team_id' => $first->id, 'label' => 'Men'],
            ['team_id' => $first->id, 'label' => 'Women'],
            ['team_id' => $second->id, 'label' => ''],
        ]])
        ->assertHasNoFormErrors()
        ->assertNotified('Entries saved');

    $pairs = EventEntry::query()->where('event_id', $event->id)->get(['id', 'event_id', 'team_id', 'label'])
        ->map(fn (EventEntry $entry): string => $entry->team_id.'/'.($entry->label ?? '-'))
        ->sort()
        ->values()
        ->all();

    expect($pairs)->toBe(collect([$first->id.'/Men', $first->id.'/Women', $second->id.'/-'])->sort()->values()->all());
    expect(Support::audit())->toHaveCount(1);
});

it('tells the officer about a duplicate entry and changes nothing', function (): void {
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [
            ['team_id' => $team->id, 'label' => ''],
            ['team_id' => $team->id, 'label' => ''],
        ]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->count())->toBe(0);
});

it('tells the officer that an approved event keeps its entries', function (): void {
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->locked()->create();
    $team = TeamFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['team_id' => $team->id, 'label' => '']]])
        ->assertNotified('Locked by an approved result');

    expect(EventEntry::query()->count())->toBe(0);
});

it('tells the officer an entry cannot be removed once the event has results and keeps all entries', function (): void {
    actingAs(Support::user(Role::Organizer));
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $kept = TeamFactory::new()->createOne();
    $removed = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($kept->id)->create();
    EventEntry::factory()->forEvent($event->id)->forTeam($removed->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['team_id' => $kept->id, 'label' => '']]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(2);
});

it('tells the officer an entry cannot be added once the event has results and keeps the entries', function (): void {
    actingAs(Support::user(Role::Organizer));
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $first = TeamFactory::new()->createOne();
    $second = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($first->id)->create();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['team_id' => $first->id, 'label' => ''], ['team_id' => $second->id, 'label' => '']]])
        ->assertNotified('Validation failed');

    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('keeps the entries when a read-only role forges the action', function (Role $role): void {
    actingAs(Support::user($role));
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();

    Livewire::test(EntriesRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
        ->callAction(TestAction::make('editEntries')->table(), ['entries' => [['team_id' => $team->id, 'label' => '']]])
        ->assertNotified('Forbidden');

    expect(EventEntry::query()->count())->toBe(0);
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
]);
