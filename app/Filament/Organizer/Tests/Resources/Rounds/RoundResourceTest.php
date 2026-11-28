<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\ScoringWorld;
use App\Filament\Organizer\Resources\Rounds\Pages\CreateRound;
use App\Filament\Organizer\Resources\Rounds\Pages\EditRound;
use App\Filament\Organizer\Resources\Rounds\Pages\ListRounds;
use App\Filament\Organizer\Resources\Rounds\RoundResource;
use Database\Factories\EventEntryFactory;
use Database\Factories\VenueFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;

beforeEach(function (): void {
    Filament::setCurrentPanel('organizer');
});

it('lists rounds by event then sequence and names the event of each', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, name: 'Basketball');
    ScoringWorld::event($catalog, 8, name: 'Volleyball');
    $volleyballFinal = Round::factory()->forEvent(8)->inSequence(2)->createOne(['name' => 'Final']);
    $basketballFinal = Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Final']);
    $volleyballHeat = Round::factory()->forEvent(8)->inSequence(1)->createOne(['name' => 'Heat 1']);
    $basketballHeat = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    $component = Livewire::test(ListRounds::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$basketballHeat, $basketballFinal, $volleyballHeat, $volleyballFinal], inOrder: true);

    $component->assertTableColumnFormattedStateSet('event_id', 'Basketball', $basketballHeat);
    $component->assertTableColumnFormattedStateSet('event_id', 'Volleyball', $volleyballFinal);
});

it('searches rounds by name', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $heat = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);
    $final = Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Grand final']);

    Livewire::test(ListRounds::class)
        ->searchTable('final')
        ->assertCanSeeTableRecords([$final])
        ->assertCanNotSeeTableRecords([$heat]);
});

it('asks the catalog for the current edition once for the page and looks nothing up per row', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, name: 'Basketball');
    ScoringWorld::event($catalog, 8, name: 'Volleyball');

    foreach ([1, 2, 3] as $sequence) {
        Round::factory()->forEvent(7)->inSequence($sequence)->createOne();
        Round::factory()->forEvent(8)->inSequence($sequence)->createOne();
    }

    Livewire::test(ListRounds::class)->assertOk();

    expect($catalog->currentEditionCalls)->toBe(1)
        ->and($catalog->findCalls)->toBe(0);
});

it('lists only the rounds of events of the current edition', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog(1);
    ScoringWorld::event($catalog, 7, editionId: 1, name: 'Basketball');
    ScoringWorld::event($catalog, 8, editionId: 2, name: 'Rehearsal basketball');
    $current = Round::factory()->forEvent(7)->inSequence(1)->createOne();
    $other = Round::factory()->forEvent(8)->inSequence(1)->createOne();

    Livewire::test(ListRounds::class)
        ->assertCanSeeTableRecords([$current])
        ->assertCanNotSeeTableRecords([$other]);
});

it('lists no rounds while no edition is current', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(null), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(ListRounds::class)
        ->assertOk()
        ->assertCanNotSeeTableRecords([$round]);
});

it('does not open the edit page of a round that belongs to another edition', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(1), 8, editionId: 2);
    $round = Round::factory()->forEvent(8)->createOne();

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])->assertNotFound();
});

it('names an event the current edition does not list by a placeholder in the filter indicator', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::catalog();

    Livewire::test(ListRounds::class)
        ->filterTable('event_id', 404)
        ->assertSee('Event: Event #404');
});

it('filters the list by event and names the event in the filter indicator', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, name: 'Basketball');
    ScoringWorld::event($catalog, 8, name: 'Volleyball');
    $basketball = Round::factory()->forEvent(7)->inSequence(1)->createOne();
    $volleyball = Round::factory()->forEvent(8)->inSequence(1)->createOne();

    Livewire::test(ListRounds::class)
        ->filterTable('event_id', 8)
        ->assertCanSeeTableRecords([$volleyball])
        ->assertCanNotSeeTableRecords([$basketball])
        ->assertSee('Event: Volleyball');
});

it('encodes round and event names that contain markup', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, name: '<img src=x onerror=alert(1)>');
    Round::factory()->forEvent(7)->createOne(['name' => '<script>alert(1)</script>']);

    Livewire::test(ListRounds::class)
        ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->assertSeeHtml('&lt;img src=x onerror=alert(1)&gt;')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<img src=x onerror=alert(1)>');
});

it('searches events through the event catalog and shows the stored event by name', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, name: 'Basketball');
    ScoringWorld::event($catalog, 8, name: 'Volleyball');
    ScoringWorld::event($catalog, 9, name: 'Chess');

    Livewire::test(CreateRound::class)
        ->assertFormFieldExists('event_id', fn (Select $field): bool => $field->getSearchResults('ball') === [7 => 'Basketball', 8 => 'Volleyball']);
});

it('creates a round through the save action and audits it', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12, 13], editionId: 3);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'judged', 'entry_order' => [12, 11]])
        ->call('create')
        ->assertHasNoFormErrors();

    assertDatabaseHas('rounds', ['event_id' => 7, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'judged', 'official_version_id' => null]);

    $round = Round::query()->firstOrFail();
    $audit = AuditLogReader::all();

    expect($round->entryOrder())->toBe([12, 11])
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['edition_id'])->toBe(3)
        ->and($audit[0]['subject_id'])->toBe($round->id)
        ->and($audit[0]['before'])->toBeNull();
});

it('offers only the entries of the chosen event for the performance order', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, [11, 12]);
    ScoringWorld::event($catalog, 8, [21]);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7])
        ->assertFormFieldExists('entry_order', fn (Select $field): bool => array_keys($field->getOptions()) === [11, 12]);
});

it('shows a required error for the fields an officer leaves empty', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => null, 'name' => '', 'sequence' => null, 'kind' => null])
        ->call('create')
        ->assertHasFormErrors(['event_id' => 'required', 'sequence' => 'required', 'kind' => 'required'])
        ->assertHasNoFormErrors(['name']);

    assertDatabaseCount('rounds', 0);
});

it('rejects a sequence outside the stored range', function (int $sequence, string $rule): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'name' => 'Heat 1', 'sequence' => $sequence, 'kind' => 'informational'])
        ->call('create')
        ->assertHasFormErrors(['sequence' => $rule]);

    assertDatabaseCount('rounds', 0);
})->with([
    'zero' => [0, 'min'],
    'above the limit' => [65536, 'max'],
]);

it('tells the officer when the sequence is already taken and stores nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'name' => 'Heat 2', 'sequence' => 1, 'kind' => 'informational'])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('rounds', 1);
    expect(AuditLogReader::all())->toBe([]);
});

it('rejects a forged form that names an event that does not exist', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 404, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'informational'])
        ->call('create')
        ->assertHasFormErrors(['event_id']);

    assertDatabaseCount('rounds', 0);
});

it('rejects a forged form that lists an entry of another event', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7, [11]);
    ScoringWorld::event($catalog, 8, [21]);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'informational', 'entry_order' => [11, 21]])
        ->call('create')
        ->assertHasFormErrors(['entry_order.1']);

    assertDatabaseCount('rounds', 0);
});

it('edits a round through the save action and audits the change', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(3), 7, [11, 12], editionId: 3);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->assertFormSet(['name' => 'Heat 1', 'sequence' => 1])
        ->fillForm(['name' => 'Semifinal', 'entry_order' => [12, 11]])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('rounds', ['id' => $round->id, 'name' => 'Semifinal', 'event_id' => 7]);

    $audit = AuditLogReader::all();

    expect(Round::query()->findOrFail($round->id)->entryOrder())->toBe([12, 11])
        ->and($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['edition_id'])->toBe(3)
        ->and($audit[0]['before'])->toEqual(['name' => 'Heat 1', 'entry_order' => []])
        ->and($audit[0]['after'])->toEqual(['name' => 'Semifinal', 'entry_order' => [12, 11]]);
});

it('shows the event of a stored round by name and locks the field', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, name: 'Basketball');
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->assertFormFieldDisabled('event_id')
        ->assertFormFieldExists('event_id', fn (Select $field): bool => $field->getOptionLabel() === 'Basketball');
});

it('locks the kind of a round once its event has a result and keeps it open before', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    $open = Round::factory()->forEvent(7)->inSequence(1)->createOne();
    $withResults = Round::factory()->forEvent(8)->inSequence(1)->createOne();
    ScoringWorld::resultVersion(8);

    Livewire::test(EditRound::class, ['record' => $open->getRouteKey()])->assertFormFieldEnabled('kind');
    Livewire::test(EditRound::class, ['record' => $withResults->getRouteKey()])->assertFormFieldDisabled('kind');
});

it('tells the officer a forged kind change is refused once the event has a result and keeps the kind', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);
    ScoringWorld::resultVersion(7);

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->fillForm(['kind' => 'judged'])
        ->call('save')
        ->assertNotified('Validation failed');

    assertDatabaseHas('rounds', ['id' => $round->id, 'kind' => 'informational']);
    expect(AuditLogReader::all())->toBe([]);
});

it('keeps the event of a round whatever the form sends', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog();
    ScoringWorld::event($catalog, 7);
    ScoringWorld::event($catalog, 8);
    $round = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Heat 1']);

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->fillForm(['event_id' => 8, 'name' => 'Moved'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('rounds', ['id' => $round->id, 'event_id' => 7, 'name' => 'Moved']);
});

it('tells the officer when the new sequence is taken and changes nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    Round::factory()->forEvent(7)->inSequence(1)->createOne();
    $round = Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Heat 2']);

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->fillForm(['sequence' => 1])
        ->call('save')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseHas('rounds', ['id' => $round->id, 'sequence' => 2]);
    expect(AuditLogReader::all())->toBe([]);
});

it('deletes an unused round from the table through the delete action and audits it', function (): void {
    $user = User::factory()->organizer()->create();
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(ListRounds::class)
        ->callTableAction('delete', $round);

    assertModelMissing($round);

    $audit = AuditLogReader::all();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($user->id)
        ->and($audit[0]['subject_id'])->toBe($round->id)
        ->and($audit[0]['after'])->toBeNull();
});

it('deletes a round from its edit page', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect();

    assertModelMissing($round);
});

it('tells the officer a round that is still used cannot be deleted and keeps it', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();
    ScoringWorld::resultVersion(7, $round->id);

    Livewire::test(ListRounds::class)
        ->callTableAction('delete', $round)
        ->assertNotified('Validation failed');

    assertModelExists($round);
    expect(AuditLogReader::all())->toBe([]);
});

it('lets staff roles open the list, SSG officers and JPG admins create, and only SSG officers delete', function (User $user, bool $canView, bool $canCreate, bool $canDelete): void {
    actingAs($user);

    expect(RoundResource::canViewAny())->toBe($canView)
        ->and(RoundResource::canCreate())->toBe($canCreate)
        ->and(RoundResource::canDeleteAny())->toBe($canDelete);
})->with([
    'organizer' => [fn (): User => User::factory()->organizer()->create(), true, true, true],
    'admin' => [fn (): User => User::factory()->admin()->create(), true, true, false],
    'tabulator' => [fn (): User => User::factory()->tabulator()->create(), true, false, false],
    'publication' => [fn (): User => User::factory()->publication()->create(), true, false, false],
    'volunteer' => [fn (): User => User::factory()->volunteer()->create(), false, false, false],
]);

it('shows a JPG admin the edit action but not the delete action', function (): void {
    actingAs(User::factory()->admin()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(ListRounds::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$round])
        ->assertTableActionVisible('edit', $round)
        ->assertTableActionHidden('delete', $round);
});

it('lets a JPG admin create and edit a round through the save action', function (): void {
    $admin = User::factory()->admin()->create();
    actingAs($admin);
    ScoringWorld::event(ScoringWorld::catalog(), 7);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'informational'])
        ->call('create')
        ->assertHasNoFormErrors();

    $round = Round::query()->firstOrFail();

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    assertDatabaseHas('rounds', ['id' => $round->id, 'name' => 'Renamed']);
});

it('keeps the round and hides the delete action on the edit page of a JPG admin', function (): void {
    actingAs(User::factory()->admin()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])
        ->assertActionHidden('delete')
        ->assertOk();

    assertModelExists($round);
});

it('tells the officer when a forged form names an event of another edition and stores nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    $catalog = ScoringWorld::catalog(1);
    ScoringWorld::event($catalog, 7, editionId: 1);
    ScoringWorld::event($catalog, 8, editionId: 2);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 8, 'name' => 'Heat 1', 'sequence' => 1, 'kind' => 'informational'])
        ->call('create')
        ->assertNotified('Validation failed')
        ->assertNoRedirect();

    assertDatabaseCount('rounds', 0);
});

it('shows read-only staff the list without edit or delete actions', function (User $user): void {
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(ListRounds::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$round])
        ->assertTableActionHidden('edit', $round)
        ->assertTableActionHidden('delete', $round);
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
]);

it('forbids read-only staff from opening the create and edit pages', function (User $user): void {
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(CreateRound::class)->assertForbidden();
    Livewire::test(EditRound::class, ['record' => $round->getRouteKey()])->assertForbidden();
})->with([
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('keeps a round when read-only staff forge the delete action', function (User $user): void {
    actingAs($user);
    ScoringWorld::event(ScoringWorld::catalog(), 7);
    $round = Round::factory()->forEvent(7)->createOne();

    Livewire::test(ListRounds::class)
        ->mountAction(TestAction::make('delete')->table($round))
        ->callMountedAction();

    assertModelExists($round);
    expect(DB::table('rounds')->count())->toBe(1);
})->with([
    'admin' => fn (): User => User::factory()->admin()->create(),
    'tabulator' => fn (): User => User::factory()->tabulator()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
]);

it('forbids volunteers and guests from the list', function (): void {
    ScoringWorld::catalog();

    Livewire::test(ListRounds::class)->assertForbidden();

    actingAs(User::factory()->volunteer()->create());

    Livewire::test(ListRounds::class)->assertForbidden();
});

it('creates a scheduled match whose second side is the winner of an earlier round', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12, 13]);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 11]);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $round1 = Round::factory()->forEvent(7)->inSequence(1)->createOne(['name' => 'Round 1']);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'sequence' => 2, 'kind' => 'informational', 'format' => 'match'])
        ->assertFormFieldExists('side_2', fn (Select $field): bool => $field->getOptions() === [
            'Teams' => ['entry:11' => 'D11 - Team 11', 'entry:12' => 'D12 - Team 12', 'entry:13' => 'D13 - Team 13'],
            'Earlier rounds' => ['winner:'.$round1->id => 'Winner of Round 1', 'loser:'.$round1->id => 'Loser of Round 1'],
        ])
        ->fillForm([
            'side_1' => 'entry:11',
            'side_2' => 'winner:'.$round1->id,
            'starts_at' => '2027-03-23 08:00:00',
            'venue_id' => $venue->id,
            'day_number' => '1',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $match = Round::query()->where('sequence', 2)->firstOrFail();

    expect($match->name)->toBe('Round 2')
        ->and($match->format->value)->toBe('match')
        ->and($match->starts_at?->utc()->toDateTimeString())->toBe('2027-03-23 00:00:00')
        ->and($match->venue_id)->toBe($venue->id)
        ->and($match->day_number)->toBe('1.0')
        ->and(RoundSide::query()->where('round_id', $match->id)->orderBy('side')->get()->map(fn (RoundSide $side): string => $side->toData()->choice())->all())
        ->toBe(['entry:11', 'winner:'.$round1->id]);
});

it('shows the stored sides of a match on its edit form and hides them for a ranked round', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 11]);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 12]);
    $match = Round::factory()->forEvent(7)->inSequence(1)->match()->createOne(['name' => 'Round 1']);
    RoundSide::factory()->forRound($match->id, 1)->entry(11)->create();
    RoundSide::factory()->forRound($match->id, 2)->entry(12)->create();
    $heat = Round::factory()->forEvent(7)->inSequence(2)->createOne(['name' => 'Heat 1']);

    Livewire::test(EditRound::class, ['record' => $match->getRouteKey()])
        ->assertFormSet(['format' => 'match', 'side_1' => 'entry:11', 'side_2' => 'entry:12']);

    Livewire::test(EditRound::class, ['record' => $heat->getRouteKey()])
        ->assertFormFieldHidden('side_1');
});

it('shows a refused match as a notification and saves nothing', function (): void {
    actingAs(User::factory()->organizer()->create());
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12]);
    EventEntryFactory::new()->forEvent(7)->createOne(['id' => 11]);

    Livewire::test(CreateRound::class)
        ->fillForm(['event_id' => 7, 'sequence' => 1, 'kind' => 'informational', 'format' => 'match', 'side_1' => 'entry:11', 'side_2' => 'entry:11'])
        ->call('create')
        ->assertNotified('Validation failed');

    assertDatabaseCount('rounds', 0);
});
