<?php

declare(strict_types=1);

use App\Features\Events\Actions\DeleteEventAction;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Exceptions\EventHasResultsException;
use App\Features\Events\Models\Event;
use App\Features\Submissions\Actions\SubmitResultAction;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Features\Submissions\Tests\Support\ResultInputs;
use App\Features\Submissions\Tests\Support\SubmissionsWorld;
use App\Shared\Authorization\Role;
use Database\Factories\AttachmentFactory;
use Database\Factories\ForfeitReportFactory;
use Database\Factories\ResultVersionFactory;
use Tests\Support\Thrown;

it('knows an event without results', function (): void {
    $event = SubmissionsWorld::event(entries: 2);

    expect(resolve(EventResultGuard::class)->hasResults($event->eventId))->toBeFalse();
});

it('sees a result version in any state', function (string $state): void {
    $event = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($event->eventId)->state(['state' => $state])->createOne();

    expect(resolve(EventResultGuard::class)->hasResults($event->eventId))->toBeTrue();
})->with(['draft', 'submitted', 'under_review', 'rejected', 'approved', 'locked', 'reopened', 'superseded', 'discarded']);

it('sees a forfeit report on its own', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    ForfeitReportFactory::new()->forEvent($event->eventId)->forEventEntry($event->entryIds[0])->createOne();

    expect(resolve(EventResultGuard::class)->hasResults($event->eventId))->toBeTrue();
});

it('sees the evidence attached to a version or a report of the event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $version = ResultVersionFactory::new()->forEvent($event->eventId)->createOne();
    AttachmentFactory::new()->forVersion($version->id)->createOne();

    expect(resolve(EventResultGuard::class)->hasResults($event->eventId))->toBeTrue();
});

it('does not count the results of another event', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $other = SubmissionsWorld::event(entries: 2);
    ResultVersionFactory::new()->forEvent($other->eventId)->createOne();
    ForfeitReportFactory::new()->forEvent($other->eventId)->forEventEntry($other->entryIds[0])->createOne();

    expect(resolve(EventResultGuard::class)->hasResults($event->eventId))->toBeFalse();
});

it('asks the database one question', function (): void {
    $event = SubmissionsWorld::event(entries: 2);

    $queries = QueryCounter::during(fn () => resolve(EventResultGuard::class)->hasResults($event->eventId));

    expect($queries)->toBe(1);
});

it('stops the real delete event action once a submission exists', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $volunteer = SubmissionsWorld::volunteer($event->eventId);
    $organizer = SubmissionsWorld::user(Role::Organizer);
    app(SubmitResultAction::class)->execute($volunteer, ResultInputs::newResult($event->eventId, ResultInputs::ranked($event->entryIds)));

    $exception = Thrown::by(fn () => app(DeleteEventAction::class)->execute($organizer, $event->eventId), EventHasResultsException::class);

    expect($exception->problemType()->status())->toBe(422);
    expect(Event::query()->whereKey($event->eventId)->exists())->toBeTrue();
});

it('lets the real delete event action remove an event that has no results', function (): void {
    $event = SubmissionsWorld::event(entries: 2);
    $organizer = SubmissionsWorld::user(Role::Organizer);

    app(DeleteEventAction::class)->execute($organizer, $event->eventId);

    expect(Event::query()->whereKey($event->eventId)->exists())->toBeFalse();
});
