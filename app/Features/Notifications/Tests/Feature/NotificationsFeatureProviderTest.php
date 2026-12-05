<?php

declare(strict_types=1);

use App\Features\Events\Events\ScheduleChanged;
use App\Features\Events\Events\VolunteerAssignmentChanged;
use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Judging\Contracts\JudgeSeats;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Notifications\Actions\PurgeNotificationLogAction;
use App\Features\Notifications\Events\BroadcastNotification;
use App\Features\Notifications\Events\DatabaseNotificationsStored;
use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Listeners\DeliverNotificationOnPrepared;
use App\Features\Notifications\Listeners\PrepareNotificationsOnDomainEvent;
use App\Features\Notifications\Listeners\StoreDatabaseNotificationsOnPrepared;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Policies\NotificationLogEntryPolicy;
use App\Features\Notifications\Providers\NotificationsFeatureProvider;
use App\Features\Notifications\Support\NotifiedEvents;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\Notifications\Tests\Support\QueuedJobs;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Settings\Events\HelpTicketAnswered;
use App\Features\Settings\Events\HelpTicketOpened;
use App\Features\Standings\Events\DeductionReported;
use App\Features\Submissions\Events\ForfeitReported;
use App\Features\Submissions\Events\LateEvidenceAttached;
use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Events\QueueAgeExceeded;
use App\Features\Verification\Events\ResultApproved;
use App\Features\Verification\Events\ResultCorrected;
use App\Features\Verification\Events\ResultLocked;
use App\Features\Verification\Events\ResultOpenedForReview;
use App\Features\Verification\Events\ResultRejected;
use App\Features\Verification\Events\ResultReopened;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;

it('is listed in the bootstrap providers', function (): void {
    $registered = require base_path('bootstrap/providers.php');

    expect($registered)->toContain(NotificationsFeatureProvider::class);
});

it('listens to the twenty-one domain events of the other features', function (): void {
    $expected = [
        ScheduleChanged::class,
        VolunteerAssignmentChanged::class,
        AdminAlertRaised::class,
        JudgeRoundLocked::class,
        JudgeUnlocked::class,
        RoundTabulated::class,
        TabulationBlocked::class,
        ReleaseCompleted::class,
        HelpTicketAnswered::class,
        HelpTicketOpened::class,
        DeductionReported::class,
        ForfeitReported::class,
        LateEvidenceAttached::class,
        ResultSubmitted::class,
        QueueAgeExceeded::class,
        ResultApproved::class,
        ResultCorrected::class,
        ResultLocked::class,
        ResultOpenedForReview::class,
        ResultRejected::class,
        ResultReopened::class,
    ];
    $actual = NotifiedEvents::classes();
    sort($actual);

    expect($actual)->toBe($expected);

    foreach ($actual as $event) {
        expect(Event::hasListeners($event))->toBeTrue();
        expect(new ReflectionClass($event)->implementsInterface(ShouldDispatchAfterCommit::class))->toBeTrue();
    }
});

it('queues every listener after commit with three tries and a 5 then 15 second backoff', function (string $listener): void {
    $reflection = QueuedJobs::reflect($listener);

    expect($reflection->implementsInterface(ShouldQueue::class))->toBeTrue();
    expect($reflection->implementsInterface(ShouldQueueAfterCommit::class))->toBeTrue();
    expect($reflection->getProperty('tries')->getDefaultValue())->toBe(3);
    expect($reflection->getProperty('backoff')->getDefaultValue())->toBe([5, 15]);
})->with([
    PrepareNotificationsOnDomainEvent::class,
    StoreDatabaseNotificationsOnPrepared::class,
    DeliverNotificationOnPrepared::class,
]);

it('pushes the queue job of a domain event with the retry options of the listener', function (): void {
    $world = MatrixWorld::create();
    Queue::fake();

    event($world->event('result_approved'));

    Queue::assertPushed(
        CallQueuedListener::class,
        static fn (CallQueuedListener $job): bool => $job->class === PrepareNotificationsOnDomainEvent::class
            && $job->tries === 3
            && QueuedJobs::backoff($job) === [5, 15]
            && $job->afterCommit === true,
    );
});

it('fans a prepared notification out to the database and the realtime listener', function (): void {
    expect(Event::hasListeners(NotificationPrepared::class))->toBeTrue();

    Queue::fake();
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    event(new NotificationPrepared($plan));

    Queue::assertPushed(CallQueuedListener::class, static fn (CallQueuedListener $job): bool => $job->class === StoreDatabaseNotificationsOnPrepared::class);
    Queue::assertPushed(CallQueuedListener::class, static fn (CallQueuedListener $job): bool => $job->class === DeliverNotificationOnPrepared::class);
});

it('declares both wire events as broadcast events that dispatch after commit', function (string $event): void {
    $reflection = QueuedJobs::reflect($event);

    expect($reflection->implementsInterface(ShouldBroadcast::class))->toBeTrue();
    expect($reflection->implementsInterface(ShouldDispatchAfterCommit::class))->toBeTrue();
})->with([BroadcastNotification::class, DatabaseNotificationsStored::class]);

it('registers the log policy so that only the admin may view the log', function (): void {
    $policy = Gate::getPolicyFor(NotificationLogEntry::class);

    expect($policy instanceof NotificationLogEntryPolicy)->toBeTrue();
});

it('reads the judge seats from the contract that Judging binds', function (): void {
    $seats = resolve(JudgeSeats::class);

    expect($seats->eventIdOf(1, 1))->toBeNull();
    expect($seats->activeAssignmentIds(1))->toBe([]);
});

it('tags the log purger for the rehearsal reset with order 40', function (): void {
    $purgers = [];

    foreach (app()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $purgers[] = $purger::class;
        }
    }

    $attributes = new ReflectionClass(PurgeNotificationLogAction::class)->getAttributes(PurgeOrder::class);

    expect($purgers)->toContain(PurgeNotificationLogAction::class);
    expect($attributes)->toHaveCount(1);
    expect($attributes[0]->newInstance()->position)->toBe(40);
    expect(new ReflectionClass(PurgeNotificationLogAction::class)->implementsInterface(RehearsalPurger::class))->toBeTrue();
});
