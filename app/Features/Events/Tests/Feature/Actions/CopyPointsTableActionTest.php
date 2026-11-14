<?php

declare(strict_types=1);

use App\Features\Events\Actions\CopyPointsTableAction;
use App\Features\Events\DTOs\CopyPointsTableData;
use App\Features\Events\Exceptions\EventValidationException;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Authorization\Role;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

/**
 * @return array<int, int>
 */
function pointsTableOf(int $eventId): array
{
    $tenths = [];

    foreach (PointsTableRow::query()->where('event_id', $eventId)->orderBy('rank')->get(['id', 'event_id', 'rank', 'points']) as $row) {
        $tenths[$row->rank] = $row->tenths();
    }

    return $tenths;
}

it('copies the points table of another event of the same edition and audits the source', function (): void {
    $actor = Support::actor(Role::Organizer);
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(2, '7.5')->create();
    PointsTableRow::factory()->forEvent($target->id)->ranked(1, '99.0')->create();

    $copied = app(CopyPointsTableAction::class)->execute($actor, new CopyPointsTableData($target->id, $source->id));

    expect($copied->eventId)->toBe($target->id)
        ->and($copied->tenthsByRank)->toBe([1 => 100, 2 => 75])
        ->and(pointsTableOf($target->id))->toBe([1 => 100, 2 => 75])
        ->and(pointsTableOf($source->id))->toBe([1 => 100, 2 => 75]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('points_table.updated')
        ->and($audit[0]['subject_id'])->toBe($target->id)
        ->and($audit[0]['before'])->toBe(['points' => ['1' => '99.0']])
        ->and($audit[0]['after'])->toBe(['points' => ['1' => '10.0', '2' => '7.5'], 'copied_from_event_id' => $source->id]);
});

it('does nothing when the target already has the same table', function (): void {
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($target->id)->ranked(1, '10.0')->create();

    app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($target->id, $source->id));

    expect(Support::audit())->toBe([]);
});

it('refuses to copy a table that is empty', function (): void {
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($target->id, $source->id));

    $exception = Thrown::by($attempt, InvalidPointsTableException::class);

    expect($exception->problemDetail())->toBe('The event to copy from has no points table.');
});

it('refuses to copy an event onto itself', function (): void {
    $event = Event::factory()->create();

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($event->id, $event->id));

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.source_event_id');
});

it('refuses to copy from an event of another edition', function (): void {
    $source = Event::factory()->create();
    $target = Event::factory()->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($target->id, $source->id));

    $exception = Thrown::by($attempt, EventValidationException::class);

    expect($exception->problemExtensions())->toHaveKey('errors.source_event_id');
    expect(pointsTableOf($target->id))->toBe([]);
});

it('refuses to overwrite the table of an event with an approved result', function (): void {
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->locked()->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($target->id, $source->id));

    $exception = Thrown::by($attempt, PointsTableLockedException::class);

    expect($exception->problemDetail())->toBe('Result already approved');
    expect(pointsTableOf($target->id))->toBe([]);
});

it('refuses to copy a table onto an event that is not scored', function (): void {
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->unscored()->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute(Support::actor(Role::Organizer), new CopyPointsTableData($target->id, $source->id));

    $exception = Thrown::by($attempt, InvalidPointsTableException::class);

    expect($exception->problemDetail())->toBe('An event that is not scored cannot have a points table.');
});

it('refuses roles that may not change a points table and audits the attempt', function (Role $role): void {
    $edition = Support::edition();
    $source = Event::factory()->forEdition($edition->id)->create();
    $target = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($source->id)->ranked(1, '10.0')->create();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(CopyPointsTableAction::class)->execute($actor, new CopyPointsTableData($target->id, $source->id));

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(pointsTableOf($target->id))->toBe([]);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['reason'])->toBe('events.points_table.save');
})->with([
    'admin' => Role::Admin,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('reports an unknown or deleted event as not found', function (): void {
    $edition = Support::edition();
    $target = Event::factory()->forEdition($edition->id)->create();
    $deleted = Event::factory()->forEdition($edition->id)->create();
    PointsTableRow::factory()->forEvent($deleted->id)->ranked(1, '10.0')->create();
    $deleted->delete();
    $actor = Support::actor(Role::Organizer);

    expect(fn (): mixed => app(CopyPointsTableAction::class)->execute($actor, new CopyPointsTableData($target->id, $deleted->id + 1)))->toThrow(ModelNotFoundException::class);
    expect(fn (): mixed => app(CopyPointsTableAction::class)->execute($actor, new CopyPointsTableData($target->id, $deleted->id)))->toThrow(ModelNotFoundException::class);
    expect(fn (): mixed => app(CopyPointsTableAction::class)->execute($actor, new CopyPointsTableData($deleted->id + 1, $target->id)))->toThrow(ModelNotFoundException::class);
});
