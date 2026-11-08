<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\BroadcastRealtimeNotificationAction;
use App\Features\Notifications\Actions\StoreDatabaseNotificationsAction;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Events\DatabaseNotificationsStored;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\Notifications\Tests\Support\QueuedJobs;
use Illuminate\Broadcasting\BroadcastEvent;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Queue;

const NOTIFICATION_PAYLOAD_KEYS = ['category', 'edition', 'event', 'occurred_at', 'status', 'summary', 'type', 'url'];

it('broadcasts a staff notice once on the private role channel of the edition', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->sent)->toHaveCount(1);
    expect($recorder->sent[0]['channels'])->toBe(['private-role.tabulator.'.$world->editionId]);
    expect($recorder->sent[0]['event'])->toBe('result.approved');
});

it('sends the documented payload fields and nothing else', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    $payload = $recorder->sent[0]['payload'];
    unset($payload['socket']);
    $keys = array_keys($payload);
    sort($keys);

    expect($keys)->toBe(NOTIFICATION_PAYLOAD_KEYS);
    expect($payload['type'])->toBe('result.approved');
    expect($payload['edition'])->toBeString();
    expect($payload['event'])->toBe('Basketball');
    expect($payload['category'])->toBe('Sports');
    expect($payload['status'])->toBe('Verified');
    expect($payload['occurred_at'])->toBe('2026-12-14T14:00:00+08:00');
});

it('sends text fields only, never a record id, a user id or a score value', function (string $case, string $group): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event($case)), $group);

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    $payload = $recorder->sent[0]['payload'];
    unset($payload['socket']);

    foreach ($payload as $value) {
        expect($value === null || is_string($value))->toBeTrue();
    }

    expect(array_keys($payload))->not->toContain('version_id', 'user_id', 'judge_assignment_id', 'event_id', 'scores', 'total');
})->with([
    'approved to tabulator' => ['result_approved', 'tabulator'],
    'rejected to the owner' => ['result_rejected', 'volunteer'],
    'locked to the judge' => ['judge_round_locked', 'judge'],
    'unlocked to the judge' => ['judge_unlocked', 'judge'],
    'tabulated to publication' => ['round_tabulated', 'publication'],
    'blocked to organizer' => ['tabulation_blocked', 'organizer'],
]);

it('tells a judge no count, no total and no other judge', function (string $case): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event($case)), 'judge');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    $value = $recorder->sent[0]['payload']['summary'];
    $summary = is_string($value) ? $value : '';

    expect($summary)->not->toBe('');
    expect($summary)->not->toMatch('/\d/');
    expect($summary)->not->toContain('judges');
    expect($summary)->not->toContain('pressed lock');
})->with(['judge_round_locked', 'judge_unlocked']);

it('addresses the owner and each assigned volunteer on the own private user channel', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('schedule_changed')), 'assigned_volunteers');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->channelNames())->toBe(['private-user.'.$world->owner, 'private-user.'.$world->assigned]);
});

it('addresses a judge on the private channel of the assignment', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('judge_unlocked')), 'judge');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->channelNames())->toBe(['private-judge.'.$world->judgeAssignment]);
});

it('addresses a system alert on the global JPG channel without an edition', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('health_alert')), 'admin');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->channelNames())->toBe(['private-role.admin']);
    expect($recorder->sent[0]['payload']['edition'])->toBeNull();

    $row = NotificationLogEntry::query()->sole();

    expect($row->recipient_type)->toBe('role.admin');
    expect($row->recipient_id)->toBeNull();
});

it('logs one sent row per broadcast target', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('schedule_changed')), 'assigned_volunteers');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    $rows = NotificationLogEntry::query()->where('channel', NotificationChannel::Reverb->value)->orderBy('recipient_id')->get();

    expect($rows)->toHaveCount(2);
    expect($rows->pluck('recipient_type')->all())->toBe(['user', 'user']);
    expect($rows->pluck('recipient_id')->all())->toBe([$world->owner, $world->assigned]);
    expect($rows->pluck('status')->all())->toBe([DeliveryStatus::Sent, DeliveryStatus::Sent]);
});

it('splits a large audience into calls of at most one hundred channels', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();

    for ($i = 0; $i < 103; $i++) {
        NotificationWorld::volunteerAssignedTo($world->eventId);
    }

    $plan = Plans::plan(Plans::compose($world->event('schedule_changed')), 'assigned_volunteers');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->sent)->toHaveCount(2);
    expect(count($recorder->sent[0]['channels']))->toBe(100);
    expect(count($recorder->sent[1]['channels']))->toBe(5);
});

it('skips the broadcast and logs why when realtime notifications are switched off', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    NotificationWorld::flags(reverb: false, database: true);
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 1);

    expect($recorder->sent)->toBe([]);

    $row = NotificationLogEntry::query()->sole();

    expect($row->status)->toBe(DeliveryStatus::Skipped);
    expect($row->error)->toBe(BroadcastRealtimeNotificationAction::DISABLED_REASON);
});

it('logs a failed attempt with a scrubbed error, rethrows, and logs the successful retry', function (): void {
    $world = MatrixWorld::create();
    $broken = NotificationWorld::failBroadcasts('Could not reach https://reverb.example:8080/apps/1/events?auth_key=TOPSECRET&auth_signature=abc after 5 seconds');
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    $action = resolve(BroadcastRealtimeNotificationAction::class);

    $attempt = function () use ($action, $plan): void {
        $action->execute($plan, 1);
    };

    expect($attempt)->toThrow(BroadcastException::class);

    $failed = NotificationLogEntry::query()->sole();

    expect($broken->calls)->toBe(1);
    expect($failed->status)->toBe(DeliveryStatus::Failed);
    expect($failed->attempts)->toBe(1);
    expect($failed->error)->toContain('BroadcastException');
    expect($failed->error)->toContain('[url]');
    expect($failed->error)->not->toContain('TOPSECRET');
    expect($failed->error)->not->toContain('reverb.example');

    $recorder = NotificationWorld::recordBroadcasts();
    $action->execute($plan, 2);

    expect($recorder->sent)->toHaveCount(1);

    $rows = NotificationLogEntry::query()->orderBy('attempts')->get();

    expect($rows->pluck('status')->all())->toBe([DeliveryStatus::Failed, DeliveryStatus::Sent]);
    expect($rows->pluck('attempts')->all())->toBe([1, 2]);
});

it('keeps the stored database notification when the realtime attempt fails', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::failBroadcasts('connection refused');
    Queue::fake();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    $attempt = function () use ($plan): void {
        resolve(BroadcastRealtimeNotificationAction::class)->execute($plan, 3);
    };

    expect($attempt)->toThrow(BroadcastException::class);
    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect(DatabaseNotification::query()->where('notifiable_id', $world->tabulator)->count())->toBe(1);

    $failed = NotificationLogEntry::query()->where('channel', NotificationChannel::Reverb->value)->sole();
    $stored = NotificationLogEntry::query()->where('channel', NotificationChannel::Database->value)->sole();

    expect($failed->status)->toBe(DeliveryStatus::Failed);
    expect($failed->attempts)->toBe(3);
    expect($stored->status)->toBe(DeliveryStatus::Sent);
});

it('asks the open bells of the recipients to refresh once the database rows are stored', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect($recorder->sent)->toHaveCount(1);
    expect($recorder->sent[0]['event'])->toBe(DatabaseNotificationsStored::EVENT_NAME);
    expect($recorder->sent[0]['channels'])->toBe(['private-user.'.$world->tabulator]);
    expect(array_keys($recorder->sent[0]['payload']))->toBe(['socket']);
});

it('queues the bell refresh with its own retries so that a Reverb outage cannot fail the database delivery', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::failBroadcasts('connection refused');
    Queue::fake();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect(DatabaseNotification::query()->count())->toBe(1);

    Queue::assertPushed(
        BroadcastEvent::class,
        static fn (BroadcastEvent $job): bool => $job->event instanceof DatabaseNotificationsStored
            && $job->event->userIds === [$world->tabulator]
            && $job->tries === 3
            && QueuedJobs::backoff($job) === [5, 15],
    );
});

it('does not refresh bells when realtime notifications are switched off', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    NotificationWorld::flags(reverb: false, database: true);
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect($recorder->sent)->toBe([]);
    expect(DatabaseNotification::query()->count())->toBe(1);
    expect(NotificationLogEntry::query()->where('channel', NotificationChannel::Reverb->value)->count())->toBe(0);
});
