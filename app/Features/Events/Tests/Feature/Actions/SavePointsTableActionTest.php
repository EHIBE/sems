<?php

declare(strict_types=1);

use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\Exceptions\ForbiddenException;
use App\Features\Events\Exceptions\InvalidPointsTableException;
use App\Features\Events\Exceptions\PointsTableLockedException;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Features\Events\Tests\Support\FailingAuditRecorder;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Thrown;

/**
 * @param  array<int, int>  $tenthsByRank
 */
function pointsInput(int $eventId, array $tenthsByRank): SavePointsTableData
{
    $rows = [];

    foreach ($tenthsByRank as $rank => $tenths) {
        $rows[] = new PointsRowData($rank, $tenths);
    }

    return new SavePointsTableData($eventId, $rows);
}

it('saves a points table as decimal points and audits the old and new table', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();

    $saved = app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, [1 => 100, 2 => 80, 3 => 65, 4 => 40, 5 => 20]));

    expect($saved->eventId)->toBe($event->id)
        ->and($saved->tenthsByRank)->toBe([1 => 100, 2 => 80, 3 => 65, 4 => 40, 5 => 20]);
    $stored = PointsTableRow::query()
        ->where('event_id', $event->id)
        ->orderBy('rank')
        ->get()
        ->map(fn (PointsTableRow $row): string => (string) $row->points)
        ->all();

    expect($stored)->toBe(['10.0', '8.0', '6.5', '4.0', '2.0']);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('points_table.updated')
        ->and($audit[0]['subject_type'])->toBe('points_table')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['edition_id'])->toBe($event->edition_id)
        ->and($audit[0]['before'])->toBe(['points' => []])
        ->and($audit[0]['after'])->toBe(['points' => ['1' => '10.0', '2' => '8.0', '3' => '6.5', '4' => '4.0', '5' => '2.0']]);
});

it('accepts equal points for neighbouring ranks and a zero', function (): void {
    $event = Event::factory()->create();

    $saved = app(SavePointsTableAction::class)->execute(Support::actor(Role::SsgOfficer), pointsInput($event->id, [1 => 50, 2 => 50, 3 => 0]));

    expect($saved->tenthsByRank)->toBe([1 => 50, 2 => 50, 3 => 0]);
});

it('replaces the previous table and clears it when the rows are empty', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '8.0')->create();

    $replaced = app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, [1 => 30]));
    expect($replaced->tenthsByRank)->toBe([1 => 30]);

    $cleared = app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, []));
    expect($cleared->isEmpty())->toBeTrue();
    expect(PointsTableRow::query()->where('event_id', $event->id)->count())->toBe(0);
});

it('writes and audits nothing when the table does not change', function (): void {
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    app(SavePointsTableAction::class)->execute(Support::actor(Role::SsgOfficer), pointsInput($event->id, [1 => 100]));

    expect(Support::audit())->toBe([]);
});

it('rejects a table that breaks the rules and keeps the old one', function (Closure $rows, string $message): void {
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    $actor = Support::actor(Role::SsgOfficer);

    /** @var array<int, PointsRowData> $input */
    $input = $rows();

    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute($actor, new SavePointsTableData($event->id, $input));

    $exception = Thrown::by($attempt, InvalidPointsTableException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed)
        ->and($exception->problemDetail())->toBe($message)
        ->and($exception->problemExtensions())->toBe(['errors' => ['points_table' => [$message]]]);
    expect(PointsTableRow::query()->where('event_id', $event->id)->count())->toBe(1);
    expect(Support::audit())->toBe([]);
})->with([
    'a gap in the ranks' => [fn (): array => [new PointsRowData(1, 100), new PointsRowData(3, 50)], 'Ranks must be contiguous from 1.'],
    'ranks that do not start at 1' => [fn (): array => [new PointsRowData(2, 100)], 'Ranks must be contiguous from 1.'],
    'rank zero' => [fn (): array => [new PointsRowData(0, 100), new PointsRowData(1, 50)], 'Ranks must be contiguous from 1.'],
    'the same rank twice' => [fn (): array => [new PointsRowData(1, 100), new PointsRowData(1, 50)], 'Each rank can appear only once.'],
    'points that increase' => [fn (): array => [new PointsRowData(1, 50), new PointsRowData(2, 100)], 'Points must not increase as the rank gets worse.'],
    'negative points' => [fn (): array => [new PointsRowData(1, -10)], 'Points cannot be negative.'],
    'points above the column size' => [fn (): array => [new PointsRowData(1, 1000000)], 'Points cannot be larger than 99999.9.'],
    'more than 100 ranks' => [fn (): array => array_map(fn (int $rank): PointsRowData => new PointsRowData($rank, 0), range(1, 101)), 'A points table can have at most 100 ranks.'],
]);

it('sorts rows that arrive out of order', function (): void {
    $event = Event::factory()->create();

    $saved = app(SavePointsTableAction::class)->execute(Support::actor(Role::SsgOfficer), new SavePointsTableData($event->id, [
        new PointsRowData(3, 20),
        new PointsRowData(1, 100),
        new PointsRowData(2, 50),
    ]));

    expect($saved->tenthsByRank)->toBe([1 => 100, 2 => 50, 3 => 20]);
});

it('refuses to edit the table of an event with an approved result', function (Closure $lock): void {
    /** @var Event $event */
    $event = $lock();

    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute(Support::actor(Role::SsgOfficer), pointsInput($event->id, [1 => 100]));

    $exception = Thrown::by($attempt, PointsTableLockedException::class);

    expect($exception->problemDetail())->toBe('Result already approved')
        ->and($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(PointsTableRow::query()->count())->toBe(0);
    expect(Support::audit())->toBe([]);
})->with([
    'official version' => [function (): Event {
        $event = Event::factory()->create();
        $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();

        return $event;
    }],
    'locked event' => [fn (): Event => Event::factory()->locked()->create()],
]);

it('refuses a points table for an event that is not scored but lets it be cleared', function (): void {
    $actor = Support::actor(Role::SsgOfficer);
    $event = Event::factory()->unscored()->create();

    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, [1 => 100]));

    $exception = Thrown::by($attempt, InvalidPointsTableException::class);

    expect($exception->problemDetail())->toBe('An event that is not scored cannot have a points table.');
    expect(app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, []))->isEmpty())->toBeTrue();
});

it('lets only the SSG officer change a points table and audits the refusals', function (Role $role): void {
    $event = Event::factory()->create();
    $actor = Support::actor($role);

    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, [1 => 100]));

    expect($attempt)->toThrow(ForbiddenException::class);
    expect(PointsTableRow::query()->count())->toBe(0);

    $audit = Support::audit();

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['action'])->toBe('auth.denied')
        ->and($audit[0]['subject_type'])->toBe('points_table')
        ->and($audit[0]['subject_id'])->toBe($event->id)
        ->and($audit[0]['reason'])->toBe('events.points_table.save');
})->with([
    'jpg_admin' => Role::JpgAdmin,
    'coa_member' => Role::CoaMember,
    'tvp_staff' => Role::TvpStaff,
    'volunteer' => Role::Volunteer,
]);

it('reports an unknown event as not found', function (): void {
    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute(Support::actor(Role::SsgOfficer), pointsInput(999, [1 => 100]));

    expect($attempt)->toThrow(ModelNotFoundException::class);
});

it('keeps the old table when the audit row cannot be written', function (): void {
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();
    $actor = Support::actor(Role::SsgOfficer);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    $attempt = fn (): mixed => app(SavePointsTableAction::class)->execute($actor, pointsInput($event->id, [1 => 30, 2 => 20]));

    expect($attempt)->toThrow(RuntimeException::class, 'The audit log is unavailable.');
    expect(PointsTableRow::query()->where('event_id', $event->id)->count())->toBe(1);
});
