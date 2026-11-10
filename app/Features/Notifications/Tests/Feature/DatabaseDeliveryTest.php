<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\StoreDatabaseNotificationsAction;
use App\Features\Notifications\Enums\DeliveryStatus;
use App\Features\Notifications\Enums\NotificationChannel;
use App\Features\Notifications\Exceptions\MissingNotifiableModelException;
use App\Features\Notifications\Models\NotificationLogEntry;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Features\Verification\Events\ResultApproved;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Filament\Notifications\Livewire\DatabaseNotifications;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('stores the Filament database payload for every user of the role', function (): void {
    $world = MatrixWorld::create();
    $secondTabulator = NotificationWorld::user(Role::Tabulator);
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect(DatabaseNotification::query()->count())->toBe(2);

    $record = DatabaseNotification::query()->where('notifiable_id', $world->tabulator)->sole();
    /** @var array<string, mixed> $data */
    $data = $record->data;

    expect($record->type)->toBe('result.approved');
    expect($record->notifiable_type)->toBe(config('auth.providers.users.model'));
    expect($record->read_at)->toBeNull();
    expect($data['format'])->toBe('filament');
    expect($data['title'])->toBe('Result verified: Basketball');
    expect($data['body'])->toBe('Basketball final ranking verified. Public release at 16:05.');
    expect($data['status'])->toBe('success');
    expect($data['duration'])->toBe('persistent');
    expect($data)->not->toHaveKey('id');
    expect(DatabaseNotification::query()->where('notifiable_id', $secondTabulator)->exists())->toBeTrue();
});

it('links the notification to the page of the recipient surface', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    /** @var array<string, mixed> $data */
    $data = DatabaseNotification::query()->where('notifiable_id', $world->tabulator)->sole()->data;
    $actions = $data['actions'];

    expect($actions)->toBeArray();
    expect(json_encode($actions, JSON_THROW_ON_ERROR))->toContain(str_replace('/', '\/', '/tabulator/review/'.MatrixWorld::VERSION_ID));
});

it('stores user text escaped so that markup in an event name is never rendered', function (): void {
    $world = MatrixWorld::create();
    $eventId = NotificationWorld::event($world->editionId, '<script>alert(1)</script> Cup');
    $event = new ResultApproved($world->editionId, $eventId, null, MatrixWorld::VERSION_ID, 1, $world->tabulator, null, CarbonImmutable::parse('2026-12-14 08:05:00', 'UTC'), false);
    $plan = Plans::plan(Plans::compose($event), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    /** @var array<string, mixed> $data */
    $data = DatabaseNotification::query()->where('notifiable_id', $world->tabulator)->sole()->data;

    expect($data['title'])->toBe('Result verified: &lt;script&gt;alert(1)&lt;/script&gt; Cup');
    expect($data['body'])->not->toContain('<script>');
});

it('stores a replayed delivery once and logs both attempts', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    $action = resolve(StoreDatabaseNotificationsAction::class);

    $action->execute($plan, 1);
    $action->execute($plan, 2);

    expect(DatabaseNotification::query()->count())->toBe(1);

    $attempts = NotificationLogEntry::query()
        ->where('channel', NotificationChannel::Database->value)
        ->orderBy('attempts')
        ->get()
        ->map(static fn (NotificationLogEntry $entry): int => $entry->attempts)
        ->all();

    expect($attempts)->toBe([1, 2]);
});

it('logs one sent row per user and never the summary of the notice', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_rejected')), 'volunteer');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    $rows = NotificationLogEntry::query()->where('channel', NotificationChannel::Database->value);

    expect($rows->count())->toBe(1);

    $row = $rows->sole();

    expect($row->notification_type)->toBe('result.rejected');
    expect($row->recipient_type)->toBe('user');
    expect($row->recipient_id)->toBe($world->owner);
    expect($row->status)->toBe(DeliveryStatus::Sent);
    expect($row->attempts)->toBe(1);
    expect($row->error)->toBeNull();
});

it('stores nothing and logs the recipients as skipped when database notifications are switched off', function (): void {
    $world = MatrixWorld::create();
    NotificationWorld::flags(reverb: true, database: false);
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'publication');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect(DatabaseNotification::query()->count())->toBe(0);

    $row = NotificationLogEntry::query()->sole();

    expect($row->status)->toBe(DeliveryStatus::Skipped);
    expect($row->channel)->toBe(NotificationChannel::Database);
    expect($row->recipient_id)->toBe($world->publication);
    expect($row->error)->toBe(StoreDatabaseNotificationsAction::DISABLED_REASON);
});

it('logs a failed attempt and lets the queue retry when the user model is not configured', function (): void {
    $world = MatrixWorld::create();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    config(['auth.providers.users.model' => null]);

    $attempt = function () use ($plan): void {
        resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 2);
    };

    expect($attempt)->toThrow(MissingNotifiableModelException::class);

    $row = NotificationLogEntry::query()->sole();

    expect($row->status)->toBe(DeliveryStatus::Failed);
    expect($row->attempts)->toBe(2);
    expect($row->error)->toContain('MissingNotifiableModelException');
    expect(DatabaseNotification::query()->count())->toBe(0);
});

it('shows the notification in the bell of its recipient only', function (): void {
    Filament::setCurrentPanel('tabulator');
    $world = MatrixWorld::create();
    $tabulator = NotificationWorld::actor(Role::Tabulator);
    $publication = NotificationWorld::actor(Role::Publication);
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');
    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    actingAs($tabulator);
    Livewire::test(DatabaseNotifications::class)
        ->assertSee('Result verified')
        ->assertSee('Basketball final ranking verified.');

    actingAs($publication);
    Livewire::test(DatabaseNotifications::class)
        ->assertDontSee('Result verified');
});
