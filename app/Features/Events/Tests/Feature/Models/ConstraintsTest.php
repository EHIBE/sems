<?php

declare(strict_types=1);

use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Models\ScheduleChange;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('allows only one event per name in an edition at the storage level', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other');
    Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']);

    expect(fn (): mixed => Event::factory()->forEdition($edition->id)->create(['name' => 'Basketball']))->toThrow(UniqueConstraintViolationException::class);
    expect(Event::factory()->forEdition($other->id)->create(['name' => 'Basketball']))->toBeInstanceOf(Event::class);
});

it('allows one entry per team and label, treating a missing label as an empty label', function (): void {
    $event = Event::factory()->create();
    $team = TeamFactory::new()->createOne();
    EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create();

    expect(fn (): mixed => EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->create())->toThrow(UniqueConstraintViolationException::class);
    expect(fn (): mixed => DB::table('event_entries')->insert(['event_id' => $event->id, 'team_id' => $team->id, 'label' => '']))->toThrow(UniqueConstraintViolationException::class);
    expect(EventEntry::factory()->forEvent($event->id)->forTeam($team->id)->labelled('Women')->create())->toBeInstanceOf(EventEntry::class);
});

it('links an entry to a session once and drops the link with the session', function (): void {
    $event = Event::factory()->create();
    $session = EventSession::factory()->create(['event_id' => $event->id]);
    $entry = EventEntry::factory()->forEvent($event->id)->forTeam(TeamFactory::new()->createOne()->id)->create();
    $session->entries()->attach($entry->id);

    expect(function () use ($session, $entry): void {
        $session->entries()->attach($entry->id);
    })->toThrow(UniqueConstraintViolationException::class)
        ->and($session->entries()->pluck('event_entries.id')->all())->toBe([$entry->id]);

    $session->forceDelete();

    expect(DB::table('event_session_entries')->count())->toBe(0);
});

it('allows one primary volunteer per event and one assignment per volunteer', function (): void {
    $event = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->primary()->create();

    expect(fn (): mixed => VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($dan->id)->primary()->create())->toThrow(UniqueConstraintViolationException::class);
    expect(fn (): mixed => VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($vic->id)->create())->toThrow(UniqueConstraintViolationException::class);
    expect(VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($dan->id)->create())->toBeInstanceOf(VolunteerAssignment::class);
});

it('allows many non-primary volunteers and a primary in another event', function (): void {
    $first = Event::factory()->create();
    $second = Event::factory()->create();
    $vic = UserFactory::new()->volunteer()->createOne();
    $dan = UserFactory::new()->volunteer()->createOne();

    VolunteerAssignment::factory()->forEvent($first->id)->forVolunteer($vic->id)->create();
    VolunteerAssignment::factory()->forEvent($first->id)->forVolunteer($dan->id)->create();
    VolunteerAssignment::factory()->forEvent($first->id)->forVolunteer(UserFactory::new()->volunteer()->createOne()->id)->primary()->create();
    VolunteerAssignment::factory()->forEvent($second->id)->forVolunteer($vic->id)->primary()->create();

    expect(VolunteerAssignment::query()->count())->toBe(4);
});

it('allows one points row per rank of an event', function (): void {
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    expect(fn (): mixed => PointsTableRow::factory()->forEvent($event->id)->ranked(1, '8.0')->create())->toThrow(UniqueConstraintViolationException::class);
});

it('refuses negative points where the engine supports a check', function (): void {
    $event = Event::factory()->create();

    expect(fn (): mixed => PointsTableRow::factory()->forEvent($event->id)->ranked(1, '-1.0')->create())->toThrow(QueryException::class);
})->skip(fn (): bool => DB::getDriverName() !== 'mysql', 'The points check constraint exists on MySQL only; the Action rejects negative points on every engine.');

it('stores points with one decimal and reads them back without float error', function (): void {
    $event = Event::factory()->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '7.1')->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(2, '0.3')->create();

    $first = PointsTableRow::query()->where('event_id', $event->id)->where('rank', 1)->firstOrFail();
    $second = PointsTableRow::query()->where('event_id', $event->id)->where('rank', 2)->firstOrFail();

    expect($first->points)->toBe('7.1')
        ->and($first->tenths())->toBe(71)
        ->and($second->points)->toBe('0.3')
        ->and($second->tenths())->toBe(3);
});

it('keeps half days as one decimal', function (): void {
    $session = EventSession::factory()->labelled('Day 0.5', '0.5')->create();

    expect(EventSession::query()->findOrFail($session->id)->day_number)->toBe('0.5');
});

it('stores a schedule change once and refuses to change or delete it', function (): void {
    $change = ScheduleChange::factory()->create();

    expect($change->created_at)->not->toBeNull()
        ->and(ScheduleChange::query()->count())->toBe(1);

    $change->after = ['venue_id' => 1];

    $fresh = ScheduleChange::query()->findOrFail($change->id);

    expect(fn (): bool => $change->save())->toThrow(ImmutableRecordException::class);
    expect(fn (): ?bool => $change->delete())->toThrow(ImmutableRecordException::class);
    expect(fn (): bool => $fresh->update(['after' => ['venue_id' => 2]]))->toThrow(ImmutableRecordException::class);
    expect(ScheduleChange::query()->count())->toBe(1);
});

it('soft deletes events, sessions and entries', function (): void {
    $event = Event::factory()->create();
    $session = EventSession::factory()->forEvent($event->id)->create();
    $entry = EventEntry::factory()->forEvent($event->id)->create();

    $session->delete();
    $entry->delete();
    $event->delete();

    expect(Event::query()->count())->toBe(0)
        ->and(Event::withTrashed()->count())->toBe(1)
        ->and(EventSession::withTrashed()->count())->toBe(1)
        ->and(EventEntry::withTrashed()->count())->toBe(1);
});
