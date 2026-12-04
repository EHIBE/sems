<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\DeliverNotificationAction;
use App\Features\Notifications\Actions\Engines\FallbackPlan;
use App\Features\Notifications\Actions\SendEmailNotificationAction;
use App\Features\Notifications\Actions\SendWebPushNotificationAction;
use App\Features\Notifications\Actions\StoreDatabaseNotificationsAction;
use App\Features\Notifications\Contracts\WebPushGateway;
use App\Features\Notifications\DTOs\PlannedNotification;
use App\Features\Notifications\DTOs\PushReport;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\Notifications\Support\ChannelSenders;
use App\Features\Notifications\Tests\Support\FakePushGateway;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use Database\Factories\PushSubscriptionFactory;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;

/**
 * @param  array<string, bool|Throwable>  $outcomes
 * @param  list<string>  $calls
 */
function fallbackChain(array $outcomes, array &$calls): DeliverNotificationAction
{
    $senders = new ChannelSenders;

    foreach (NotificationChannel::cases() as $channel) {
        $senders->register($channel, function () use ($channel, $outcomes, &$calls): bool {
            $calls[] = $channel->value;
            $outcome = $outcomes[$channel->value] ?? false;

            return $outcome instanceof Throwable ? throw $outcome : $outcome;
        });
    }

    return new DeliverNotificationAction(new FallbackPlan, $senders);
}

function fallbackPlan(MatrixWorld $world, string $group): PlannedNotification
{
    return Plans::plan(Plans::compose($world->event('result_approved')), $group);
}

it('stops at the first channel that delivers', function (): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain(['reverb' => true], $calls)->execute(fallbackPlan($world, 'tabulator'), 1);

    expect($calls)->toBe(['reverb']);
});

it('sends email to staff only after the socket failed or skipped', function (bool|RuntimeException $reverb): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain(['reverb' => $reverb, 'email' => true], $calls)->execute(fallbackPlan($world, 'tabulator'), 1);

    expect($calls)->toBe(['reverb', 'email']);
})->with([
    'failed' => fn (): RuntimeException => new RuntimeException('down'),
    'skipped' => false,
]);

it('sends web push to a volunteer together with the socket and has no later channel', function (): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain(['reverb' => true, 'web_push' => true], $calls)->execute(fallbackPlan($world, 'volunteer'), 1);

    expect($calls)->toBe(['reverb', 'web_push']);
});

it('does not retry when the socket delivered and the push failed', function (): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain(['reverb' => true, 'web_push' => new RuntimeException('push down')], $calls)->execute(fallbackPlan($world, 'volunteer'), 1);

    expect($calls)->toBe(['reverb', 'web_push']);
});

it('rethrows the first failure when no channel delivered so that the queue retries', function (): void {
    $world = MatrixWorld::create();
    $calls = [];
    $chain = fallbackChain(['reverb' => new RuntimeException('socket down'), 'email' => new LogicException('smtp down')], $calls);

    expect(fn () => $chain->execute(fallbackPlan($world, 'tabulator'), 1))->toThrow(RuntimeException::class, 'socket down');
    expect($calls)->toBe(['reverb', 'email']);
});

it('never sends Telegram through the chain', function (): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain([], $calls)->execute(fallbackPlan($world, 'tabulator'), 1);

    expect($calls)->toBe(['reverb', 'email']);
});

it('does not throw when every channel only skipped', function (): void {
    $world = MatrixWorld::create();
    $calls = [];

    fallbackChain([], $calls)->execute(fallbackPlan($world, 'volunteer'), 1);

    expect($calls)->toBe(['reverb', 'web_push']);
});

it('pushes a minimal notice to the devices of the recipient and logs it', function (): void {
    $world = MatrixWorld::create();
    $gateway = new FakePushGateway;
    app()->instance(WebPushGateway::class, $gateway);
    PushSubscriptionFactory::new()->forUser($world->owner)->atEndpoint('https://push.example.test/a')->createOne();
    PushSubscriptionFactory::new()->forUser($world->bystander)->createOne();

    expect(resolve(SendWebPushNotificationAction::class)->execute(fallbackPlan($world, 'volunteer'), 1))->toBeTrue();

    $payload = json_decode($gateway->sent[0]['payload'], true);

    expect($gateway->sent)->toHaveCount(1)
        ->and(array_keys(is_array($payload) ? $payload : []))->toBe(['title', 'body', 'url'])
        ->and($gateway->sent[0]['endpoint'])->toBe('https://push.example.test/a');

    $row = NotificationLogEntry::query()->where('channel', NotificationChannel::WebPush->value)->sole();

    expect($row->status)->toBe(DeliveryStatus::Sent)
        ->and($row->recipient_id)->toBe($world->owner)
        ->and($row->error)->toBeNull();
});

it('removes a subscription the push service reports as gone and records the failure', function (int $status): void {
    $world = MatrixWorld::create();
    app()->instance(WebPushGateway::class, new FakePushGateway(reports: ['https://push.example.test/gone' => new PushReport(false, true)]));
    PushSubscriptionFactory::new()->forUser($world->owner)->atEndpoint('https://push.example.test/gone')->createOne();

    expect(fn () => resolve(SendWebPushNotificationAction::class)->execute(fallbackPlan($world, 'volunteer'), 1))->toThrow(RuntimeException::class);

    expect(PushSubscription::query()->count())->toBe(0)
        ->and(NotificationLogEntry::query()->where('channel', NotificationChannel::WebPush->value)->sole()->status)->toBe(DeliveryStatus::Failed);
})->with([404, 410]);

it('skips web push and says why when the keys are missing, with no device or in a rehearsal edition', function (): void {
    $world = MatrixWorld::create();
    $action = fn (): SendWebPushNotificationAction => resolve(SendWebPushNotificationAction::class);
    PushSubscriptionFactory::new()->forUser($world->owner)->createOne();

    app()->instance(WebPushGateway::class, new FakePushGateway(configured: false));
    expect($action()->execute(fallbackPlan($world, 'volunteer'), 1))->toBeFalse();

    app()->instance(WebPushGateway::class, new FakePushGateway);
    PushSubscription::query()->delete();
    expect($action()->execute(fallbackPlan($world, 'volunteer'), 1))->toBeFalse();

    $errors = NotificationLogEntry::query()->where('channel', NotificationChannel::WebPush->value)->orderBy('id')->pluck('error')->all();

    expect($errors)->toBe([SendWebPushNotificationAction::NOT_CONFIGURED_REASON, SendWebPushNotificationAction::NO_DEVICE_REASON]);
});

it('never pushes in a rehearsal edition', function (): void {
    $rehearsal = MatrixWorld::create(rehearsal: true);
    $gateway = new FakePushGateway;
    app()->instance(WebPushGateway::class, $gateway);
    PushSubscriptionFactory::new()->forUser($rehearsal->owner)->createOne();

    expect(resolve(SendWebPushNotificationAction::class)->execute(fallbackPlan($rehearsal, 'volunteer'), 1))->toBeFalse();
    expect($gateway->sent)->toBe([])
        ->and(NotificationLogEntry::query()->where('channel', NotificationChannel::WebPush->value)->count())->toBe(0);
});

it('sends email only through a real mailer to recipients with an address', function (): void {
    $world = MatrixWorld::create();
    Mail::fake();
    config(['mail.default' => 'smtp']);

    expect(resolve(SendEmailNotificationAction::class)->execute(fallbackPlan($world, 'tabulator'), 1))->toBeTrue();
    Mail::assertSentCount(1);

    expect(resolve(SendEmailNotificationAction::class)->execute(fallbackPlan($world, 'volunteer'), 1))->toBeFalse();
    Mail::assertSentCount(1);
    expect(NotificationLogEntry::query()->where('channel', NotificationChannel::Email->value)->orderBy('id')->pluck('error')->all())->toBe([null, SendEmailNotificationAction::NO_ADDRESS_REASON]);
});

it('skips email while the mailer only logs', function (string $mailer): void {
    $world = MatrixWorld::create();
    Mail::fake();
    config(['mail.default' => $mailer]);

    expect(resolve(SendEmailNotificationAction::class)->execute(fallbackPlan($world, 'tabulator'), 1))->toBeFalse();
    Mail::assertNothingSent();
    expect(NotificationLogEntry::query()->where('channel', NotificationChannel::Email->value)->sole()->error)->toBe(SendEmailNotificationAction::NOT_CONFIGURED_REASON);
})->with(['log', 'array']);

it('writes the database row first and lets a failed channel never undo it', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::failBroadcasts('connection refused');
    Queue::fake();
    app()->instance(WebPushGateway::class, new FakePushGateway(configured: false));
    $plan = fallbackPlan($world, 'volunteer');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect(fn () => resolve(DeliverNotificationAction::class)->execute($plan, 1))->toThrow(BroadcastException::class);
    expect(DatabaseNotification::query()->where('notifiable_id', $world->owner)->count())->toBe(1)
        ->and(NotificationLogEntry::query()->where('channel', NotificationChannel::Reverb->value)->sole()->status)->toBe(DeliveryStatus::Failed)
        ->and(NotificationLogEntry::query()->where('channel', NotificationChannel::WebPush->value)->sole()->status)->toBe(DeliveryStatus::Skipped);
});
