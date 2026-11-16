<?php

declare(strict_types=1);

use App\Features\Health\Events\AdminAlertRaised;
use App\Features\Notifications\Actions\NotifyAction;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Events\NotificationPrepared;
use App\Features\Notifications\Listeners\BroadcastRealtimeOnPrepared;
use App\Features\Notifications\Listeners\PrepareNotificationsOnDomainEvent;
use App\Features\Notifications\Listeners\StoreDatabaseNotificationsOnPrepared;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\PublicRanking\Events\ReleaseCompleted;
use App\Features\Verification\Events\QueueAgeExceeded;
use Carbon\CarbonImmutable;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Event;
use LogicException;

/**
 * @return list<int>
 */
function notificationsNotifiedUsers(): array
{
    $ids = [];

    foreach (DatabaseNotification::query()->pluck('notifiable_id') as $id) {
        $ids[] = is_int($id) || is_string($id) ? (int) $id : throw new LogicException('Unexpected notifiable id.');
    }

    return notificationsSorted($ids);
}

/**
 * @param  list<int>  $ids
 * @return list<int>
 */
function notificationsSorted(array $ids): array
{
    sort($ids);

    return $ids;
}

it('stores a database notification for each recipient and broadcasts on the role and user channels', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event($world->event('result_approved'));

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->tabulator, $world->organizer, $world->publication, $world->owner]));
    expect($broadcaster->channelNames())->toContain(
        'private-role.tabulator.'.$world->editionId,
        'private-role.organizer.'.$world->editionId,
        'private-role.publication.'.$world->editionId,
        'private-user.'.$world->owner,
    );
    expect($broadcaster->channelNames())->not->toContain('private-role.admin', 'private-user.'.$world->bystander);
});

it('notifies the assigned volunteers and judges of a schedule change on their own channels', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event($world->event('schedule_changed'));

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->organizer, $world->tabulator, $world->publication, $world->owner, $world->assigned]));
    expect($broadcaster->channelNames())->toContain(
        'private-user.'.$world->owner,
        'private-user.'.$world->assigned,
        'private-judge.'.$world->judgeAssignment,
    );
    expect($broadcaster->channelNames())->not->toContain('private-user.'.$world->assignedElsewhere, 'private-judge.'.$world->otherJudgeAssignment);
});

it('tells a judge about an unlock on the judge channel only and never stores a database row for a judge', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event($world->event('judge_unlocked'));

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->organizer, $world->tabulator]));
    expect($broadcaster->channelNames())->toContain('private-judge.'.$world->judgeAssignment);
    expect(DatabaseNotification::query()->where('notifiable_id', $world->publication)->exists())->toBeFalse();
});

it('delivers a system alert to JPG only', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event(new AdminAlertRaised('failed_jobs', 'critical', 'Three jobs failed in the last ten minutes.'));

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->adminUser]));
    expect($broadcaster->channelNames())->toContain('private-role.admin');
    expect($broadcaster->channelNames())->not->toContain('private-role.tabulator.'.$world->editionId);
});

it('delivers a late backup or a full disk to JPG like every other system alert', function (string $kind, string $message): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event(new AdminAlertRaised($kind, 'critical', $message));

    $notification = DatabaseNotification::query()->firstOrFail();

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->adminUser]));
    expect($broadcaster->channelNames())->toContain('private-role.admin');
    expect($broadcaster->channelNames())->not->toContain('private-role.tabulator.'.$world->editionId);
    expect($notification->type)->toBe('health.alert');
    expect(data_get($notification->data, 'title'))->toBe('System alert');
    expect(data_get($notification->data, 'body'))->toBe($message);
})->with([
    'late backup' => ['backup_late', 'Last backup: 4 days ago. backups: 4 days ago (3 kept). Expected every night.'],
    'full disk' => ['disk_space_low', 'Disk free: 2.1 GB free (93% used). Storage: 2.1 GB free of 30 GB (93% used).'],
]);

it('tells nobody about a release that released no result', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();

    event(new ReleaseCompleted($world->editionId, 5, 0, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC')));

    expect(notificationsNotifiedUsers())->toBe([]);
    expect($broadcaster->channelNames())->toBe([]);
    expect(NotificationLogEntry::query()->count())->toBe(0);
});

it('logs every attempt of the pipeline with its channel, recipient and status', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('result_approved'));

    $database = NotificationLogEntry::query()->where('channel', NotificationChannel::Database->value)->get();
    $reverb = NotificationLogEntry::query()->where('channel', NotificationChannel::Reverb->value)->get();

    expect($database)->toHaveCount(4);
    expect($database->pluck('status')->unique()->all())->toBe([DeliveryStatus::Sent]);
    expect($database->pluck('notification_type')->unique()->all())->toBe(['result.approved']);
    expect($reverb->pluck('recipient_type')->sort()->values()->all())->toBe(['role.organizer', 'role.publication', 'role.tabulator', 'user']);
    expect($reverb->pluck('status')->unique()->all())->toBe([DeliveryStatus::Sent]);
});

it('stamps every log row with the edition and the subject of the event', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('result_approved'));

    $rows = NotificationLogEntry::query()->get();

    expect($rows->count())->toBeGreaterThan(0);
    expect($rows->pluck('edition_id')->unique()->all())->toBe([$world->editionId]);
    expect($rows->pluck('subject_id')->unique()->all())->toBe([MatrixWorld::VERSION_ID]);
});

it('stamps the log rows of a forfeit with the forfeit report', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('forfeit_reported'));

    expect(NotificationLogEntry::query()->pluck('subject_id')->unique()->all())->toBe([12]);
});

it('stamps the log rows of a judge lock with the assignment of the judge', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('judge_round_locked'));

    expect(NotificationLogEntry::query()->pluck('subject_id')->unique()->all())->toBe([$world->judgeAssignment]);
    expect(NotificationLogEntry::query()->pluck('edition_id')->unique()->all())->toBe([$world->editionId]);
});

it('stamps a system alert with no edition and no subject', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('health_alert'));

    $rows = NotificationLogEntry::query()->get();

    expect($rows->count())->toBeGreaterThan(0);
    expect($rows->pluck('edition_id')->unique()->all())->toBe([null]);
    expect($rows->pluck('subject_id')->unique()->all())->toBe([null]);
});

it('never writes a summary, a reason, an event name or a link into the delivery log', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();

    event($world->event('result_rejected'));

    $log = NotificationLogEntry::query()->get()->toJson();

    expect(NotificationLogEntry::query()->count())->toBeGreaterThan(0);
    expect($log)->not->toContain('Basketball');
    expect($log)->not->toContain('unreadable');
    expect($log)->not->toContain('final ranking');
    expect($log)->not->toContain('http');
});

it('writes nothing and sends nothing when both channels are switched off but still logs the skipped attempts', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();
    NotificationWorld::flags(reverb: false, database: false);

    event($world->event('result_approved'));

    expect(DatabaseNotification::query()->count())->toBe(0);
    expect($broadcaster->sent)->toBe([]);
    expect(NotificationLogEntry::query()->where('status', '<>', DeliveryStatus::Skipped->value)->count())->toBe(0);
    expect(NotificationLogEntry::query()->where('status', DeliveryStatus::Skipped->value)->count())->toBeGreaterThan(0);
});

it('still stores the database notification when only realtime is switched off', function (): void {
    $world = MatrixWorld::create();
    $broadcaster = NotificationWorld::recordBroadcasts();
    NotificationWorld::flags(reverb: false, database: true);

    event($world->event('result_approved'));

    expect(notificationsNotifiedUsers())->toBe(notificationsSorted([$world->tabulator, $world->organizer, $world->publication, $world->owner]));
    expect($broadcaster->sent)->toBe([]);
});

it('does not fail an event for a role that has no account', function (): void {
    $editionId = NotificationWorld::edition();
    NotificationWorld::recordBroadcasts();

    event(new QueueAgeExceeded($editionId, 7, 45, 30));

    expect(DatabaseNotification::query()->count())->toBe(0);
    expect(NotificationLogEntry::query()->count())->toBe(0);
});

it('hands the attempt number of the queue job to the delivery log', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    NotificationWorld::recordBroadcasts();
    $job = new FakeJob;
    $job->attempts = 2;

    $listener = resolve(StoreDatabaseNotificationsOnPrepared::class);
    $listener->setJob($job);

    $listener->handle(new NotificationPrepared($plan));

    $row = NotificationLogEntry::query()->where('channel', NotificationChannel::Database->value)->first();

    expect($row?->attempts)->toBe(2);
});

it('lets the broadcast listener fail so that the queue retries while the database listener is unaffected', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    NotificationWorld::failBroadcasts('connection refused');
    $prepared = new NotificationPrepared($plan);

    $attempt = function () use ($prepared): void {
        resolve(BroadcastRealtimeOnPrepared::class)->handle($prepared);
    };

    expect($attempt)->toThrow(BroadcastException::class);

    NotificationWorld::recordBroadcasts();
    resolve(StoreDatabaseNotificationsOnPrepared::class)->handle($prepared);

    expect(DatabaseNotification::query()->where('notifiable_id', $world->tabulator)->count())->toBe(1);
    expect(NotificationLogEntry::query()->where('status', DeliveryStatus::Failed->value)->count())->toBe(1);
});

it('returns how many audiences a domain event was prepared for', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();
    $notify = resolve(NotifyAction::class);

    expect($notify->execute($world->event('result_approved')))->toBe(4);
    expect($notify->execute($world->event('late_evidence')))->toBe(1);
    expect($notify->execute(new stdClass))->toBe(0);
});

it('prepares one planned notification per audience and dispatches it once', function (): void {
    $world = MatrixWorld::create();
    /** @var list<PlannedNotification> $prepared */
    $prepared = [];
    Event::listen(NotificationPrepared::class, static function (NotificationPrepared $event) use (&$prepared): void {
        $prepared[] = $event->plan;
    });
    NotificationWorld::recordBroadcasts();

    resolve(PrepareNotificationsOnDomainEvent::class)->handle($world->event('result_rejected'));

    $groups = array_map(static fn (PlannedNotification $plan): string => $plan->audience->group->value, $prepared);
    sort($groups);

    expect($groups)->toBe(['organizer', 'publication', 'tabulator', 'volunteer']);
});
