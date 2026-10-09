<?php

declare(strict_types=1);

use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Contracts\EventAvailability;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\Queries\EloquentEventAvailability;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use Illuminate\Support\Facades\DB;

it('binds the availability contract to the Eloquent implementation', function (): void {
    expect(app(EventAvailability::class))->toBeInstanceOf(EloquentEventAvailability::class);
});

it('accepts results for an event of an edition that is not closed', function (EditionKind $kind, EditionStatus $status): void {
    $edition = Support::edition($kind, $status);
    $event = Event::factory()->forEdition($edition->id)->create();

    expect(app(EventAvailability::class)->acceptsResults($event->id))->toBeTrue();
})->with([
    'an open real edition' => [EditionKind::Real, EditionStatus::Active],
    'a draft real edition' => [EditionKind::Real, EditionStatus::Draft],
    'a draft rehearsal edition' => [EditionKind::Rehearsal, EditionStatus::Draft],
    'an active rehearsal edition' => [EditionKind::Rehearsal, EditionStatus::Active],
]);

it('refuses results for an event of a closed edition', function (EditionKind $kind): void {
    $edition = Support::edition($kind, EditionStatus::Closed);
    $event = Event::factory()->forEdition($edition->id)->create();

    expect(app(EventAvailability::class)->acceptsResults($event->id))->toBeFalse();
})->with([
    'a closed real edition' => EditionKind::Real,
    'a closed rehearsal edition' => EditionKind::Rehearsal,
]);

it('refuses results for a soft-deleted event', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    $event = Event::factory()->forEdition($edition->id)->create();
    $event->delete();

    expect(app(EventAvailability::class)->acceptsResults($event->id))->toBeFalse();
});

it('refuses results for an unknown event', function (int $eventId): void {
    Support::edition(EditionKind::Real, EditionStatus::Active);

    expect(app(EventAvailability::class)->acceptsResults($eventId))->toBeFalse();
})->with([
    'an id that does not exist' => 999,
    'zero' => 0,
    'a negative id' => -1,
]);

it('does not count the event lock, which Submissions checks on its own', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    $event = Event::factory()->forEdition($edition->id)->locked()->create();

    expect(app(EventAvailability::class)->acceptsResults($event->id))->toBeTrue();
});

it('does not count an official version either', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    $event = Event::factory()->forEdition($edition->id)->create();
    $event->forceFill(['official_version_id' => Support::resultVersion($event->id)])->save();

    expect(app(EventAvailability::class)->acceptsResults($event->id))->toBeTrue();
});

it('looks at the edition of the event asked about and not at another one', function (): void {
    $closed = Support::edition(EditionKind::Real, EditionStatus::Closed, 'Closed');
    $open = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Open');
    $inClosed = Event::factory()->forEdition($closed->id)->create();
    $inOpen = Event::factory()->forEdition($open->id)->create();
    $availability = app(EventAvailability::class);

    expect($availability->acceptsResults($inClosed->id))->toBeFalse()
        ->and($availability->acceptsResults($inOpen->id))->toBeTrue();
});

it('answers with a single query', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    $event = Event::factory()->forEdition($edition->id)->create();
    $availability = app(EventAvailability::class);

    DB::enableQueryLog();
    $availability->acceptsResults($event->id);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($queries)->toHaveCount(1);
});

it('treats an event as open again after its closed edition is reopened', function (): void {
    $edition = Support::edition(EditionKind::Real, EditionStatus::Closed);
    $event = Event::factory()->forEdition($edition->id)->create();
    $availability = app(EventAvailability::class);

    expect($availability->acceptsResults($event->id))->toBeFalse();

    DB::table('editions')->where('id', $edition->id)->update(['status' => EditionStatus::Draft->value]);

    expect($availability->acceptsResults($event->id))->toBeTrue();
});
