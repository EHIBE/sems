<?php

declare(strict_types=1);

use App\Features\Events\Actions\DeleteEventAction;
use App\Features\Events\Actions\MarkEventLockedAction;
use App\Features\Events\Actions\SaveEntriesAction;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\DTOs\EntryInputData;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Exceptions\InvalidSegmentException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventInputs;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\TeamFactory;

it('syncs the entries of a pageant to every segment and refuses entries typed on a segment', function (): void {
    $pageant = Event::factory()->pageant()->create();
    $segments = Event::factory()->segmentOf($pageant, '50.00')->count(2)->create();
    $teams = TeamFactory::new()->createMany(2);
    [$first, $second] = $teams->all();
    $organizer = Support::actor(Role::Organizer);

    app(SaveEntriesAction::class)->execute($organizer, new SaveEntriesData($pageant->id, [
        new EntryInputData($first->id),
        new EntryInputData($second->id),
    ]));

    foreach ([$pageant, ...$segments] as $event) {
        expect(EventEntry::query()->where('event_id', $event->id)->pluck('team_id')->sort()->values()->all())
            ->toBe($teams->pluck('id')->sort()->values()->all());
    }

    expect(fn (): array => app(SaveEntriesAction::class)->execute($organizer, new SaveEntriesData($segments->firstOrFail()->id, [])))
        ->toThrow(InvalidSegmentException::class, 'The entries of a segment follow its pageant. Change them on the pageant.');
});

it('refuses to delete a pageant that still has segments', function (): void {
    $pageant = Event::factory()->pageant()->create();
    Event::factory()->segmentOf($pageant, '100.00')->create();

    expect(fn () => app(DeleteEventAction::class)->execute(Support::actor(Role::Organizer), $pageant->id))
        ->toThrow(InvalidSegmentException::class, 'This pageant still has segments. Remove its segments first.');

    expect(Event::query()->find($pageant->id))->not->toBeNull();
});

it('refuses a points table on a segment', function (): void {
    $pageant = Event::factory()->pageant()->create();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create();

    expect(fn () => app(SavePointsTableAction::class)->execute(Support::actor(Role::Organizer), new SavePointsTableData($segment->id, [new PointsRowData(1, 100)])))
        ->toThrow(InvalidSegmentException::class, 'A segment earns no points. Its score counts toward its pageant only.');
});

it('locks a pageant only after every segment is locked', function (): void {
    $pageant = Event::factory()->pageant()->create();
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create();
    $lock = app(MarkEventLockedAction::class);
    $tabulator = Support::actor(Role::Tabulator);

    expect(fn () => $lock->execute($tabulator, $pageant->id, true))
        ->toThrow(InvalidSegmentException::class, 'Lock every segment before you lock the pageant.');

    $lock->execute($tabulator, $segment->id, true);
    $lock->execute($tabulator, $pageant->id, true);

    expect($pageant->refresh()->isLocked())->toBeTrue();
});

it('saves the pageant and public flags and renames the segments with the pageant', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $organizer = Support::actor(Role::Organizer);
    $action = app(SaveEventAction::class);

    $saved = $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Hiyas: Binibini', format: ScoringFormat::Rubric, releaseDelay: 30, pageant: true, openToPublic: false, releasesResults: false));
    $pageant = Event::query()->findOrFail($saved->id);
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas: Binibini, Talent']);

    expect($saved->isPageant)->toBeTrue()
        ->and($saved->isOpenToPublic)->toBeFalse()
        ->and($saved->releasesResults)->toBeFalse()
        ->and($saved->releaseDelayOverride)->toBeNull();

    $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Hiyas ng NDDU: Binibini', id: $pageant->id, format: ScoringFormat::Rubric, pageant: true));

    expect($segment->refresh()->name)->toBe('Hiyas ng NDDU: Binibini, Talent');
});

it('refuses a judged or bracket pageant, a pageant segment, and turning off Pageant while segments exist', function (): void {
    $edition = Support::edition();
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne();
    $organizer = Support::actor(Role::Organizer);
    $action = app(SaveEventAction::class);

    expect(fn () => $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Judged pageant', format: ScoringFormat::Rubric, judged: true, pageant: true)))
        ->toThrow(InvalidSegmentException::class)
        ->and(fn () => $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Bracket pageant', competition: CompetitionFormat::SingleElimination, pageant: true)))
        ->toThrow(InvalidSegmentException::class);

    $pageant = Event::factory()->forEdition($edition->id)->inCategory($category->id)->pageant()->create(['name' => 'Hiyas']);
    $segment = Event::factory()->segmentOf($pageant, '100.00')->create(['name' => 'Hiyas, Talent']);

    expect(fn () => $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Hiyas', id: $pageant->id, format: ScoringFormat::Rubric)))
        ->toThrow(InvalidSegmentException::class, 'This event still has segments. Remove them before turning off Pageant.')
        ->and(fn () => $action->execute($organizer, EventInputs::event($edition->id, $category->id, 'Hiyas, Talent', id: $segment->id, format: ScoringFormat::Rubric, judged: true, pageant: true)))
        ->toThrow(InvalidSegmentException::class, 'A segment cannot be a pageant. Segments go one level deep.');
});

it('refuses a session on a pageant, whose segments carry the schedule', function (): void {
    $pageant = Event::factory()->pageant()->create();

    expect(fn () => app(SaveSessionAction::class)->execute(Support::actor(Role::Organizer), new SaveSessionData(null, $pageant->id, null, CarbonImmutable::parse('2026-12-14 02:00:00'), null, null, null)))
        ->toThrow(InvalidSegmentException::class, 'A pageant has no sessions of its own. Schedule its segments instead.');
});
