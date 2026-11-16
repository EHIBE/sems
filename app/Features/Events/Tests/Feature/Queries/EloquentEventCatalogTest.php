<?php

declare(strict_types=1);

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsTableData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\Queries\EloquentEventCatalog;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FakeCurrentEdition;
use App\Features\Submissions\Tests\Support\QueryCounter;
use Database\Factories\CategoryFactory;
use Database\Factories\TeamFactory;
use Database\Factories\VenueFactory;
use Illuminate\Support\Facades\DB;

it('binds the event catalog contract to the Eloquent implementation', function (): void {
    Support::useEdition(Support::edition());

    expect(app(EventCatalog::class))->toBeInstanceOf(EloquentEventCatalog::class);
});

it('finds an event with its category name and result pointers', function (): void {
    Support::useEdition(Support::edition());
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $event = Event::factory()->inCategory($category->id)->withReleaseDelay(30)->locked()->create(['name' => 'Basketball']);

    $found = app(EventCatalog::class)->find($event->id);

    expect($found)->toBeInstanceOf(EventData::class)
        ->and($found?->id)->toBe($event->id)
        ->and($found?->editionId)->toBe($event->edition_id)
        ->and($found?->categoryId)->toBe($category->id)
        ->and($found?->categoryName)->toBe('Sports')
        ->and($found?->name)->toBe('Basketball')
        ->and($found?->scoringFormat)->toBe(ScoringFormat::RankPoints)
        ->and($found?->releaseDelayOverride)->toBe(30)
        ->and($found?->officialVersionId)->toBeNull()
        ->and($found?->isLocked())->toBeTrue();
});

it('does not find an unknown or deleted event', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $event->delete();

    expect(app(EventCatalog::class)->find($event->id))->toBeNull()
        ->and(app(EventCatalog::class)->find($event->id + 1))->toBeNull();
});

it('lists the events of one edition by name', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    $sports = CategoryFactory::new()->createOne(['name' => 'Sports']);
    Event::factory()->forEdition($edition->id)->inCategory($sports->id)->create(['name' => 'Volleyball']);
    Event::factory()->forEdition($edition->id)->inCategory($sports->id)->create(['name' => 'Badminton']);
    Event::factory()->forEdition($other->id)->create(['name' => 'Chess']);
    $deleted = Event::factory()->forEdition($edition->id)->create(['name' => 'Darts']);
    $deleted->delete();

    $events = app(EventCatalog::class)->forEdition($edition->id);

    expect(array_map(fn (EventData $event): string => $event->name, $events))->toBe(['Badminton', 'Volleyball'])
        ->and($events[0]->categoryName)->toBe('Sports');
    expect(app(EventCatalog::class)->forEdition($other->id + 1))->toBe([]);
});

it('lists the events of the edition the current edition contract returns', function (): void {
    $selected = Support::edition(name: 'Selected');
    $other = Support::edition(name: 'Other');
    Support::useEdition($selected, $other);
    $sports = CategoryFactory::new()->createOne(['name' => 'Sports']);
    Event::factory()->forEdition($selected->id)->inCategory($sports->id)->create(['name' => 'Volleyball']);
    Event::factory()->forEdition($selected->id)->inCategory($sports->id)->create(['name' => 'Badminton']);
    Event::factory()->forEdition($other->id)->create(['name' => 'Chess']);
    $deleted = Event::factory()->forEdition($selected->id)->create(['name' => 'Darts']);
    $deleted->delete();

    $events = app(EventCatalog::class)->forCurrentEdition();

    expect(array_map(fn (EventData $event): string => $event->name, $events))->toBe(['Badminton', 'Volleyball'])
        ->and($events[0]->editionId)->toBe($selected->id)
        ->and($events[0]->categoryName)->toBe('Sports');
});

it('follows the edition the current edition contract selects', function (): void {
    $first = Support::edition(name: 'First');
    $second = Support::edition(name: 'Second');
    Event::factory()->forEdition($first->id)->create(['name' => 'Chess']);
    Event::factory()->forEdition($second->id)->create(['name' => 'Darts']);

    app()->instance(CurrentEdition::class, new FakeCurrentEdition([$first, $second], $second->id));

    expect(array_map(fn (EventData $event): string => $event->name, app(EventCatalog::class)->forCurrentEdition()))->toBe(['Darts']);
});

it('lists no events for the current edition when none is current', function (): void {
    $edition = Support::edition();
    Event::factory()->forEdition($edition->id)->create();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));

    expect(app(EventCatalog::class)->forCurrentEdition())->toBe([]);
});

it('lists the ids of every event of an edition including deleted ones', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    $first = Event::factory()->forEdition($edition->id)->create();
    $deleted = Event::factory()->forEdition($edition->id)->create();
    $deleted->delete();

    $last = Event::factory()->forEdition($edition->id)->create();
    Event::factory()->forEdition($other->id)->create();

    expect(app(EventCatalog::class)->allIdsForEdition($edition->id))->toBe([$first->id, $deleted->id, $last->id])
        ->and(app(EventCatalog::class)->allIdsForEdition($other->id + 1))->toBe([]);
});

it('flags an event of a rehearsal edition and not one of a real edition when it finds an event', function (): void {
    $real = Support::edition(EditionKind::Real, EditionStatus::Active, 'Real');
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Rehearsal');
    $official = Event::factory()->forEdition($real->id)->create();
    $practice = Event::factory()->forEdition($rehearsal->id)->create();
    $catalog = app(EventCatalog::class);

    expect($catalog->find($official->id)?->editionIsRehearsal)->toBeFalse()
        ->and($catalog->find($practice->id)?->editionIsRehearsal)->toBeTrue();
});

it('flags every event of an edition by the kind of that edition', function (EditionKind $kind, bool $expected): void {
    $edition = Support::edition($kind, EditionStatus::Draft);
    Event::factory()->forEdition($edition->id)->create(['name' => 'Chess']);
    Event::factory()->forEdition($edition->id)->create(['name' => 'Darts']);

    $events = app(EventCatalog::class)->forEdition($edition->id);

    expect(array_map(fn (EventData $event): bool => $event->editionIsRehearsal, $events))->toBe([$expected, $expected]);
})->with([
    'a real edition' => [EditionKind::Real, false],
    'a rehearsal edition' => [EditionKind::Rehearsal, true],
]);

it('flags the events of the current edition by its kind', function (EditionKind $kind, bool $expected): void {
    $current = Support::edition($kind, EditionStatus::Active, 'Current');
    $other = Support::edition($kind === EditionKind::Real ? EditionKind::Rehearsal : EditionKind::Real, EditionStatus::Draft, 'Other');
    Support::useEdition($current, $other);
    Event::factory()->forEdition($current->id)->create(['name' => 'Chess']);

    $events = app(EventCatalog::class)->forCurrentEdition();

    expect($events)->toHaveCount(1)
        ->and($events[0]->editionIsRehearsal)->toBe($expected);
})->with([
    'a real edition' => [EditionKind::Real, false],
    'a rehearsal edition' => [EditionKind::Rehearsal, true],
]);

it('reads the edition once for a whole list and not once per event', function (): void {
    $edition = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft);
    $catalog = app(EventCatalog::class);

    Event::factory()->forEdition($edition->id)->create(['name' => 'Chess']);
    DB::enableQueryLog();
    $catalog->forEdition($edition->id);
    $withOne = count(DB::getQueryLog());
    DB::flushQueryLog();

    foreach (['Darts', 'Futsal', 'Soccer', 'Tennis'] as $name) {
        Event::factory()->forEdition($edition->id)->create(['name' => $name]);
    }

    DB::flushQueryLog();
    $events = $catalog->forEdition($edition->id);
    $withFive = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect($events)->toHaveCount(5)
        ->and($withFive)->toBe($withOne);
});

it('does not flag an event whose edition is unknown to the edition contract', function (): void {
    $event = Event::factory()->create();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));

    expect(app(EventCatalog::class)->find($event->id)?->editionIsRehearsal)->toBeFalse();
});

it('searches the events of the current edition by part of the name', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Support::useEdition($edition);
    $basketball = Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    $chess = Event::factory()->forEdition($edition->id)->create(['name' => 'Chess']);
    $volleyball = Event::factory()->forEdition($edition->id)->create(['name' => 'Volleyball']);
    Event::factory()->forEdition($other->id)->create(['name' => 'Basketball (other edition)']);

    $found = app(EventCatalog::class)->search('ball');

    expect($found)->toBe([$basketball->id => 'Basketball', $volleyball->id => 'Volleyball'])
        ->and(app(EventCatalog::class)->search('ess'))->toBe([$chess->id => 'Chess'])
        ->and(app(EventCatalog::class)->search('nothing like this'))->toBe([]);
});

it('treats percent and underscore in the term as plain characters', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $odd = Event::factory()->forEdition($edition->id)->create(['name' => '100% Filipino']);
    Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);
    Event::factory()->forEdition($edition->id)->create(['name' => 'Table_Tennis']);
    Event::factory()->forEdition($edition->id)->create(['name' => 'Table Tennis']);

    expect(app(EventCatalog::class)->search('%'))->toBe([$odd->id => '100% Filipino'])
        ->and(array_values(app(EventCatalog::class)->search('e_t')))->toBe(['Table_Tennis'])
        ->and(app(EventCatalog::class)->search("'; drop table events; --"))->toBe([]);
    expect(Event::query()->count())->toBe(4);
});

it('limits the search and orders it by name', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);

    foreach (['Delta', 'Alpha', 'Charlie', 'Bravo'] as $name) {
        Event::factory()->forEdition($edition->id)->create(['name' => $name]);
    }

    expect(array_values(app(EventCatalog::class)->search('a', 2)))->toBe(['Alpha', 'Bravo'])
        ->and(app(EventCatalog::class)->search('a', 0))->toHaveCount(1)
        ->and(app(EventCatalog::class)->search('a', 100000))->toHaveCount(4)
        ->and(app(EventCatalog::class)->search('a'))->toHaveCount(4);
});

it('searches nothing when no edition is current', function (): void {
    Support::edition();
    app()->instance(CurrentEdition::class, new FakeCurrentEdition([]));
    Event::factory()->create(['name' => 'Basketball']);

    expect(app(EventCatalog::class)->search('Basket'))->toBe([]);
});

it('lists the entries of an event with team details and team colours', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $lions = TeamFactory::new()->createOne(['code' => 'BC', 'name' => 'Business College', 'squad_name' => 'Red Lions', 'color_fill' => '#C8102E', 'color_text' => '#FFFFFF', 'color_outline' => null]);
    $wolves = TeamFactory::new()->withOutline('#6B7280')->createOne(['code' => 'CHS', 'name' => 'College of Health Sciences', 'squad_name' => 'White Wolves', 'color_fill' => '#FFFFFF', 'color_text' => '#111827']);
    EventEntry::factory()->forEvent($event->id)->forTeam($wolves->id)->create();
    EventEntry::factory()->forEvent($event->id)->forTeam($lions->id)->labelled('Women')->create();
    EventEntry::factory()->forEvent($event->id)->forTeam($lions->id)->create();

    $entries = app(EventCatalog::class)->entries($event->id);

    expect($entries)->toHaveCount(3)
        ->and($entries[0])->toBeInstanceOf(EntryData::class)
        ->and(array_map(fn (EntryData $entry): string => $entry->teamCode.'/'.($entry->label ?? '-'), $entries))->toBe(['BC/-', 'BC/Women', 'CHS/-']);

    expect($entries[0]->eventId)->toBe($event->id)
        ->and($entries[0]->teamId)->toBe($lions->id)
        ->and($entries[0]->teamName)->toBe('Business College')
        ->and($entries[0]->squadName)->toBe('Red Lions')
        ->and($entries[0]->colorFill)->toBe('#C8102E')
        ->and($entries[0]->colorText)->toBe('#FFFFFF')
        ->and($entries[0]->colorOutline)->toBeNull()
        ->and($entries[2]->colorFill)->toBe('#FFFFFF')
        ->and($entries[2]->colorText)->toBe('#111827')
        ->and($entries[2]->colorOutline)->toBe('#6B7280');
});

it('leaves out deleted entries and entries of other events', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $other = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    $removed = EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
    $removed->delete();
    EventEntry::factory()->forEvent($other->id)->forTeam($team->id)->create();

    expect(app(EventCatalog::class)->entries($event->id))->toBe([]);
});

it('lists the sessions of an event in time order with venue names', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-15 01:00:00')->labelled('Final', '2')->create();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 01:00:00', '2026-12-14 03:00:00')->atVenue($venue->id)->labelled('Round 1', '0.5')->create();
    $deleted = EventSession::factory()->forEvent($event->id)->create();
    $deleted->delete();

    $sessions = app(EventCatalog::class)->sessions($event->id);

    expect($sessions)->toHaveCount(2)
        ->and($sessions[0])->toBeInstanceOf(SessionData::class)
        ->and($sessions[0]->label)->toBe('Round 1')
        ->and($sessions[0]->venueName)->toBe('Covered Area 1')
        ->and($sessions[0]->venueId)->toBe($venue->id)
        ->and($sessions[0]->dayNumber)->toBe('0.5')
        ->and($sessions[0]->endsAt?->utc()->format('H:i'))->toBe('03:00')
        ->and($sessions[1]->label)->toBe('Final')
        ->and($sessions[1]->venueName)->toBeNull()
        ->and($sessions[1]->endsAt)->toBeNull();
});

it('returns the points table in integer tenths keyed by rank', function (): void {
    Support::useEdition(Support::edition());
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '7.5')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    $table = app(EventCatalog::class)->pointsTable($event->id);

    expect($table)->toBeInstanceOf(PointsTableData::class)
        ->and($table->eventId)->toBe($event->id)
        ->and($table->tenthsByRank)->toBe([1 => 100, 2 => 75])
        ->and($table->isEmpty())->toBeFalse();
    expect(app(EventCatalog::class)->pointsTable($event->id + 1)->isEmpty())->toBeTrue();
});

it('reads the entries, sessions and points tables of many events at once, each the same as for the event alone', function (): void {
    Support::useEdition(Support::edition());
    $first = Event::factory()->create();
    $second = Event::factory()->create();
    $empty = Event::factory()->create();
    $team = TeamFactory::new()->createOne(['code' => 'BC']);
    $other = TeamFactory::new()->createOne(['code' => 'AB']);
    $venue = VenueFactory::new()->createOne(['name' => 'Gym']);

    foreach ([$first, $second] as $event) {
        EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
        EventEntry::factory()->forEvent($event->id)->forTeam($other->id)->labelled('B')->create();
        EventSession::factory()->forEvent($event->id)->startingAt('2026-12-15 01:00:00')->create();
        EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 01:00:00')->atVenue($venue->id)->create();
        PointsTableRow::factory()->forEvent($event->id)->ranked(2, '7.5')->create();
        PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    }

    $catalog = app(EventCatalog::class);
    $unknownId = $empty->id + 1;
    $ids = [$first->id, $second->id, $empty->id, $unknownId, $first->id];

    expect($catalog->entriesForEvents($ids))->toEqual([$first->id => $catalog->entries($first->id), $second->id => $catalog->entries($second->id)]);
    expect($catalog->sessionsForEvents($ids))->toEqual([$first->id => $catalog->sessions($first->id), $second->id => $catalog->sessions($second->id)]);
    expect($catalog->pointsTablesForEvents($ids))->toEqual([
        $first->id => $catalog->pointsTable($first->id),
        $second->id => $catalog->pointsTable($second->id),
        $empty->id => $catalog->pointsTable($empty->id),
        $unknownId => $catalog->pointsTable($unknownId),
    ]);
    expect(QueryCounter::during(static fn (): array => $catalog->entriesForEvents($ids)))->toBe(2);
    expect(QueryCounter::during(static fn (): array => $catalog->sessionsForEvents($ids)))->toBe(2);
    expect(QueryCounter::during(static fn (): array => $catalog->pointsTablesForEvents($ids)))->toBe(1);
    expect(QueryCounter::during(static fn (): array => [$catalog->entriesForEvents([]), $catalog->sessionsForEvents([]), $catalog->pointsTablesForEvents([])]))->toBe(0);
});
