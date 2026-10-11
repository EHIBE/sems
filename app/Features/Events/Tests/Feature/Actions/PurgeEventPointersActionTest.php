<?php

declare(strict_types=1);

use App\Features\Events\Actions\PurgeEventPointersAction;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Models\PointsTableRow;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Container\Container;

it('clears the result pointers of the events of the edition and keeps the scenario', function (): void {
    $edition = Support::edition();
    $other = Support::edition(name: 'Other rehearsal');
    $event = Event::factory()->forEdition($edition->id)->locked()->create();
    $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();
    $untouched = Event::factory()->forEdition($other->id)->locked()->create();
    EventEntry::factory()->forEvent($event->id)->create();
    PointsTableRow::factory()->forEvent($event->id)->ranked(1, '10.0')->create();

    app(PurgeEventPointersAction::class)->execute($edition->id);

    $cleared = Event::query()->findOrFail($event->id);

    expect($cleared->official_version_id)->toBeNull()
        ->and($cleared->locked_at)->toBeNull()
        ->and($cleared->name)->toBe($event->name);
    expect(Event::query()->findOrFail($untouched->id)->locked_at)->not->toBeNull();
    expect(EventEntry::query()->where('event_id', $event->id)->count())->toBe(1)
        ->and(PointsTableRow::query()->where('event_id', $event->id)->count())->toBe(1);
});

it('also clears the pointers of deleted events of the edition', function (): void {
    $edition = Support::edition();
    $event = Event::factory()->forEdition($edition->id)->locked()->create();
    $event->delete();

    app(PurgeEventPointersAction::class)->execute($edition->id);

    expect(Event::withTrashed()->findOrFail($event->id)->locked_at)->toBeNull();
});

it('is registered as a rehearsal purger that runs at position 10', function (): void {
    $purgers = Container::getInstance()->tagged(RehearsalPurger::class);
    $classes = [];

    foreach ($purgers as $purger) {
        if (is_object($purger)) {
            $classes[] = $purger::class;
        }
    }

    expect($classes)->toContain(PurgeEventPointersAction::class);

    $attributes = new ReflectionClass(PurgeEventPointersAction::class)->getAttributes(PurgeOrder::class);

    expect($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->position)->toBe(10);
});
