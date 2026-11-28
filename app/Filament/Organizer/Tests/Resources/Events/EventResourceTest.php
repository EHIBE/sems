<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeCurrentEdition;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Filament\Organizer\Resources\Events\EventResource;
use App\Filament\Organizer\Resources\Events\Pages\CreateEvent;
use App\Filament\Organizer\Resources\Events\Pages\EditEvent;
use App\Filament\Organizer\Resources\Events\Pages\ListEvents;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertSoftDeleted;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

it('lists only the events of the current edition by name', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $volleyball = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Volleyball']);
    $badminton = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Badminton']);
    $elsewhere = Event::factory()->forEdition($other->id)->createOne(['name' => 'Chess']);
    $deleted = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Darts']);
    $deleted->delete();

    Livewire::test(ListEvents::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$badminton, $volleyball], inOrder: true)
        ->assertCanNotSeeTableRecords([$elsewhere, $deleted]);
});

it('lists nothing when no edition is current', function (): void {
    Support::edition();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->createOne();

    Livewire::test(ListEvents::class)->assertOk()->assertCanNotSeeTableRecords([$event]);
});

it('filters the list by category', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $sports = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $academic = CategoryFactory::new()->createOne(['name' => 'Academic']);
    $basketball = Event::factory()->forEdition($edition->id)->inCategory($sports->id)->createOne();
    $debate = Event::factory()->forEdition($edition->id)->inCategory($academic->id)->createOne();

    Livewire::test(ListEvents::class)
        ->filterTable('category_id', $sports->id)
        ->assertCanSeeTableRecords([$basketball])
        ->assertCanNotSeeTableRecords([$debate]);
});

it('encodes event names that contain markup', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    Event::factory()->forEdition($edition->id)->createOne(['name' => '<script>alert(1)</script>']);

    Livewire::test(ListEvents::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>');
});

it('creates an event in the current edition through the save action, seeds its entries and audits it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $user = Support::user(Role::Organizer);
    actingAs($user);
    $category = CategoryFactory::new()->createOne();
    TeamFactory::new()->count(2)->create();

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'category_id' => $category->id,
            'name' => 'Basketball',
            'scoring_format' => 'rank_points',
            'is_scored' => true,
            'is_judged' => false,
            'tie_policy' => 'average',
            'forfeit_policy' => 'close_gap',
            'round_rule' => 'none',
            'release_delay_override' => null,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('events', ['edition_id' => $edition->id, 'category_id' => $category->id, 'name' => 'Basketball']);
    expect(EventEntry::query()->count())->toBe(2);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.created')
        ->and($audit[0]['actor_id'])->toBe($user->toActorData()->id);
});

it('shows required errors for an empty name and category', function (): void {
    Support::useEdition(Support::edition());
    actingAs(Support::user(Role::Organizer));

    Livewire::test(CreateEvent::class)
        ->fillForm(['name' => '', 'category_id' => null])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'category_id' => 'required']);

    assertDatabaseCount('events', 0);
});

it('tells the officer when the name is taken in the edition and stores nothing', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $category = CategoryFactory::new()->createOne();
    Event::factory()->forEdition($edition->id)->inCategory($category->id)->createOne(['name' => 'Basketball']);

    Livewire::test(CreateEvent::class)
        ->fillForm(['category_id' => $category->id, 'name' => 'Basketball', 'scoring_format' => 'rank_points', 'tie_policy' => 'average', 'forfeit_policy' => 'close_gap', 'round_rule' => 'none'])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('events', 1);
    expect(Support::audit())->toBe([]);
});

it('tells the officer to select an edition when none is current', function (): void {
    Support::edition();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));
    actingAs(Support::user(Role::Organizer));
    $category = CategoryFactory::new()->createOne();

    Livewire::test(CreateEvent::class)
        ->fillForm(['category_id' => $category->id, 'name' => 'Basketball', 'scoring_format' => 'rank_points', 'tie_policy' => 'average', 'forfeit_policy' => 'close_gap', 'round_rule' => 'none'])
        ->call('create')
        ->assertNotified('Validation failed');

    assertDatabaseCount('events', 0);
});

it('loads an event into the edit form and saves a change through the save action', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $user = Support::user(Role::Organizer);
    actingAs($user);
    $event = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Basketball']);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormSet(['name' => 'Basketball', 'scoring_format' => 'rank_points', 'is_scored' => true])
        ->fillForm(['release_delay_override' => 45])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('events', ['id' => $event->id, 'release_delay_override' => 45]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['after'])->toBe(['release_delay_override' => 45]);
});

it('cannot open an event of another edition', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($other->id)->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])->assertNotFound();
});

it('disables the scoring format and the scored switch of an event with an approved result', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->locked()->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsDisabled('scoring_format')
        ->assertFormFieldIsDisabled('is_scored')
        ->assertFormFieldIsEnabled('name');
});

it('disables every scoring policy field of an event with an approved result and keeps the release delay editable', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->locked()->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsDisabled('is_judged')
        ->assertFormFieldIsDisabled('tie_policy')
        ->assertFormFieldIsDisabled('forfeit_policy')
        ->assertFormFieldIsDisabled('round_rule')
        ->assertFormFieldIsEnabled('release_delay_override');
});

it('disables the judged switch once the event has a result but keeps the other policy fields open', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->createOne();
    Support::resultVersion($event->id);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsDisabled('is_judged')
        ->assertFormFieldIsEnabled('tie_policy')
        ->assertFormFieldIsEnabled('forfeit_policy')
        ->assertFormFieldIsEnabled('round_rule');
});

it('keeps the judged switch open while the event has no result', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertFormFieldIsEnabled('is_judged');
});

it('refuses a forged policy change on an approved event and keeps the stored policy', function (string $field, string $value): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->locked()->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm([$field => $value])
        ->call('save')
        ->assertNotified('Locked by an approved result');

    $stored = Event::query()->findOrFail($event->id);

    expect($stored->tie_policy)->toBe(TiePolicy::Average)
        ->and($stored->forfeit_policy)->toBe(ForfeitPolicy::CloseGap)
        ->and($stored->round_rule)->toBe(RoundRule::None);
    expect(Support::audit())->toBe([]);
})->with([
    'tie policy' => ['tie_policy', 'share_higher'],
    'forfeit policy' => ['forfeit_policy', 'keep_rank'],
    'round rule' => ['round_rule', 'last_round_only'],
]);

it('refuses a forged judged switch on an event that has a result and keeps the flag', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->createOne();
    Support::resultVersion($event->id);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm(['is_judged' => true])
        ->call('save')
        ->assertNotified('Validation failed');

    expect(Event::query()->findOrFail($event->id)->is_judged)->toBeFalse();
});

it('refuses a forged scoring format change on an approved event and keeps the format', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->locked()->createOne();

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm(['scoring_format' => 'rubric'])
        ->call('save')
        ->assertNotified('Locked by an approved result');

    expect(Event::query()->findOrFail($event->id)->scoring_format)->toBe(ScoringFormat::RankPoints);
});

it('deletes an event from the table and from its edit page and audits it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $first = Event::factory()->forEdition($edition->id)->createOne();
    $second = Event::factory()->forEdition($edition->id)->createOne();

    Livewire::test(ListEvents::class)->callTableAction('delete', $first);
    Livewire::test(EditEvent::class, ['record' => $second->getRouteKey()])->callAction('delete')->assertRedirect();

    assertSoftDeleted('events', ['id' => $first->id]);
    assertSoftDeleted('events', ['id' => $second->id]);
    expect(Support::audit())->toHaveCount(2);
});

it('tells the officer an event with an approved result cannot be deleted and keeps it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $event = Event::factory()->forEdition($edition->id)->locked()->createOne();

    Livewire::test(ListEvents::class)
        ->callTableAction('delete', $event)
        ->assertNotified('Validation failed');

    assertModelExists($event);
    expect(Event::query()->find($event->id))->not->toBeNull();
});

it('tells the officer an event with submitted results cannot be deleted and keeps it', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->forEdition($edition->id)->createOne();

    Livewire::test(ListEvents::class)
        ->callTableAction('delete', $event)
        ->assertNotified('Validation failed');

    expect(Event::query()->find($event->id))->not->toBeNull();
    expect(Support::audit())->toBe([]);
});

it('applies the documented rights of every role to the resource', function (Role $role, bool $canViewAny, bool $canCreate, bool $canDelete): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->createOne();

    expect(EventResource::canViewAny())->toBe($canViewAny)
        ->and(EventResource::canCreate())->toBe($canCreate)
        ->and(EventResource::canDelete($event))->toBe($canDelete);
})->with([
    'organizer' => [Role::Organizer, true, true, true],
    'admin' => [Role::Admin, true, true, false],
    'tabulator' => [Role::Tabulator, true, false, false],
    'publication' => [Role::Publication, true, false, false],
    'volunteer' => [Role::Volunteer, false, false, false],
]);

it('forbids read-only roles from the create and edit pages', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->createOne();

    Livewire::test(CreateEvent::class)->assertForbidden();
    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])->assertForbidden();
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('keeps an event when a read-only role forges the delete action', function (Role $role): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user($role));
    $event = Event::factory()->forEdition($edition->id)->createOne();

    Livewire::test(ListEvents::class)
        ->mountAction(TestAction::make('delete')->table($event))
        ->callMountedAction();

    assertModelExists($event);
    expect(Event::query()->find($event->id))->not->toBeNull();
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'admin' => Role::Admin,
]);

it('shows the days each event spans over its rounds', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    actingAs(Support::user(Role::Organizer));
    $basketball = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Basketball (Men)']);
    RoundFactory::new()->forEvent($basketball->id)->inSequence(1)->scheduled(new CarbonImmutable('2027-03-23 00:00:00'), null, '1')->createOne();
    RoundFactory::new()->forEvent($basketball->id)->inSequence(4)->scheduled(new CarbonImmutable('2027-03-27 08:00:00'), null, '5')->createOne();
    $hipHop = Event::factory()->forEdition($edition->id)->createOne(['name' => 'Hip hop']);

    Livewire::test(ListEvents::class)
        ->assertTableColumnStateSet('days', 'Day 1 to Day 5', $basketball)
        ->assertTableColumnStateSet('days', null, $hipHop);
});
