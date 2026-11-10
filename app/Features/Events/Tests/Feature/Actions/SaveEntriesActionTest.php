<?php

declare(strict_types=1);

use App\Features\Events\Actions\SaveEntriesAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EntryInputData;
use App\Features\Events\DTOs\SaveEntriesData;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Features\Events\Tests\Support\FakeEventResultGuard;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

/**
 * @param  array<int, array{0: int, 1: string|null}>  $rows
 */
function entriesInput(int $eventId, array $rows): SaveEntriesData
{
    return new SaveEntriesData($eventId, array_map(
        static fn (array $row): EntryInputData => new EntryInputData($row[0], $row[1]),
        $rows,
    ));
}

it('adds several labelled entries for one team and returns them with team details', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne(['code' => 'BC', 'name' => 'Business College', 'squad_name' => 'Red Lions', 'color_fill' => '#C8102E']);

    $entries = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, 'Men'], [$team->id, 'Women']]));

    expect($entries)->toHaveCount(2)
        ->and($entries[0])->toBeInstanceOf(EntryData::class)
        ->and(array_map(fn (EntryData $entry): ?string => $entry->label, $entries))->toBe(['Men', 'Women'])
        ->and($entries[0]->teamCode)->toBe('BC')
        ->and($entries[0]->squadName)->toBe('Red Lions')
        ->and($entries[0]->colorFill)->toBe('#C8102E');

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('event.updated')
        ->and($audit[0]['subject_type'])->toBe('event')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and(CanonicalJson::of($audit[0]['before']))->toBe(CanonicalJson::of(['entries' => []]))
        ->and(CanonicalJson::of($audit[0]['after']))->toBe(CanonicalJson::of(['entries' => [
            ['team_id' => $team->id, 'label' => 'Men'],
            ['team_id' => $team->id, 'label' => 'Women'],
        ]]));
});

it('excludes a team that has no participant by removing its entry', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->create();
    $kept = TeamFactory::new()->createOne();
    $excluded = TeamFactory::new()->createOne();
    app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$kept->id, null], [$excluded->id, null]]));

    $entries = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$kept->id, null]]));

    expect(array_map(fn (EntryData $entry): int => $entry->teamId, $entries))->toBe([$kept->id]);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1)
        ->and(EventEntry::withTrashed()->where('event_id', $event->id)->count())->toBe(2);
});

it('restores a removed entry when the team takes part again', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));
    app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, []));

    $entries = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));

    expect($entries)->toHaveCount(1);
    expect(EventEntry::withTrashed()->where('event_id', $event->id)->count())->toBe(1);
});

it('keeps the id of an entry that stays', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    $first = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));

    $second = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, '  ']]));

    expect($second[0]->id)->toBe($first[0]->id);
    expect(Support::audit())->toHaveCount(1);
});

it('writes and audits nothing when the entries do not change', function (): void {
    $actor = Support::actor(Role::Organizer);
    $event = Event::factory()->locked()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();

    $entries = app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));

    expect($entries)->toHaveCount(1)
        ->and(Support::audit())->toBe([]);
});

it('refuses duplicate entries and unknown teams', function (Closure $rows, string $message): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    $actor = Support::actor(Role::Organizer);

    /** @var array<int, array{0: int, 1: string|null}> $input */
    $input = $rows($team->id);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, $input));

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.entries')
        ->and($exception->problemDetail())->toBe($message);
    expect(EventEntry::query()->count())->toBe(0);
})->with([
    'the same team twice without a label' => [fn (int $id): array => [[$id, null], [$id, null]], 'A team can have only one entry without a label and one entry per distinct label.'],
    'the same label twice in other letter case' => [fn (int $id): array => [[$id, 'Men'], [$id, 'men']], 'A team can have only one entry without a label and one entry per distinct label.'],
    'an unknown team' => [fn (int $id): array => [[$id + 999, null]], 'A selected team does not exist.'],
    'a long label' => [fn (int $id): array => [[$id, str_repeat('a', 256)]], 'An entry label must be at most 255 characters.'],
]);

it('lets an SSG officer and a JPG admin add entries', function (Role $role): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();

    $entries = app(SaveEntriesAction::class)->execute(Support::actor($role), entriesInput($event->id, [[$team->id, null]]));

    expect($entries)->toHaveCount(1);
})->with([
    'organizer' => Role::Organizer,
    'admin' => Role::Admin,
]);

it('does not let a JPG admin remove an entry because JPG has no delete right', function (): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
    $actor = Support::actor(Role::Admin);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, []));

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.entries.save');
});

it('refuses the other roles and audits the attempt', function (Role $role): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(EventEntry::query()->count())->toBe(0);
    expect(Support::audit())->toHaveCount(1);
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses to change the entries once a result is approved', function (): void {
    $event = Event::factory()->locked()->create();
    $team = TeamFactory::new()->createOne();

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$team->id, null]]));

    $exception = Thrown::by($attempt, PointsTableLockedException::class);

    expect($exception->problemDetail())->toBe('Result already approved');
    expect(EventEntry::query()->count())->toBe(0);
});

it('refuses to remove an entry from an event the result guard reports results for', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $kept = TeamFactory::new()->createOne();
    $removed = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($kept->id)->create();
    EventEntry::factory()->forEvent($event->id)->forTeam($removed->id)->create();

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$kept->id, null]]));

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This event has results, so its entries cannot be removed.')
        ->and($exception->problemExtensions())->toBe(['event_id' => $event->id]);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(2);
    expect(Support::audit())->toBe([]);
});

it('refuses to add an entry to an event the result guard reports results for', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(true));
    $event = Event::factory()->create();
    $first = TeamFactory::new()->createOne();
    $second = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($first->id)->create();

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$first->id, null], [$second->id, 'Women']]));

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe('This event has results, so entries cannot be added or restored.')
        ->and($exception->problemExtensions())->toBe(['event_id' => $event->id]);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);
    expect(Support::audit())->toBe([]);
});

it('refuses to restore a removed entry while a result is in flight', function (): void {
    $event = Event::factory()->create();
    $kept = TeamFactory::new()->createOne();
    $removed = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($kept->id)->create();
    $entry = EventEntry::factory()->forEvent($event->id)->forTeam($removed->id)->create();
    $entry->delete();
    Support::resultVersion($event->id);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$kept->id, null], [$removed->id, null]]));

    $exception = Thrown::by($attempt, EventHasResultsException::class);

    expect($exception->problemDetail())->toBe('This event has results, so entries cannot be added or restored.');
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1)
        ->and(EventEntry::onlyTrashed()->where('event_id', $event->id)->count())->toBe(1);
    expect(Support::audit())->toBe([]);
});

it('refuses to relabel an entry while a result is in flight because the relabel adds an entry', function (): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
    Support::resultVersion($event->id);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$team->id, 'Men']]));

    expect($attempt)->toThrow(EventHasResultsException::class);
    expect(EventEntry::query()->where('event_id', $event->id)->pluck('label')->all())->toBe([null]);
});

it('saves the entries it already has again while a result is in flight', function (): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();
    Support::resultVersion($event->id);

    $entries = app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$team->id, null]]));

    expect($entries)->toHaveCount(1);
    expect(Support::audit())->toBe([]);
});

it('adds an entry again once the event has no result', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(false));
    $event = Event::factory()->create();
    $first = TeamFactory::new()->createOne();
    $second = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($first->id)->create();

    $entries = app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$first->id, null], [$second->id, 'Women']]));

    expect($entries)->toHaveCount(2);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(2);
});

it('removes an entry when the result guard reports no results', function (): void {
    app()->instance(EventResultGuard::class, new FakeEventResultGuard(false));
    $event = Event::factory()->create();
    $kept = TeamFactory::new()->createOne();
    $removed = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($kept->id)->create();
    EventEntry::factory()->forEvent($event->id)->forTeam($removed->id)->create();

    $entries = app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput($event->id, [[$kept->id, null]]));

    expect($entries)->toHaveCount(1);
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('reports an unknown event as not found', function (): void {
    $team = TeamFactory::new()->createOne();

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute(Support::actor(Role::Organizer), entriesInput(999, [[$team->id, null]]));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('rolls the entries back when the audit row cannot be written', function (): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    $actor = Support::actor(Role::Organizer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SaveEntriesAction::class)->execute($actor, entriesInput($event->id, [[$team->id, null]]));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    expect(EventEntry::query()->count())->toBe(0);
});
