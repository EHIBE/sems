<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\StoreDatabaseNotificationsAction;
use App\Features\Notifications\Broadcasting\ChannelName;
use App\Features\Notifications\Broadcasting\UserChannel;
use App\Features\Notifications\Events\DatabaseNotificationsStored;
use App\Features\Notifications\Tests\Support\MatrixWorld;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Features\Notifications\Tests\Support\Plans;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Filament\Notifications\Livewire\DatabaseNotifications;
use Illuminate\Broadcasting\PrivateChannel;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

it('names the refresh event like the listener of the Filament bell', function (): void {
    $view = file_get_contents(base_path('vendor/filament/notifications/resources/views/database-notifications.blade.php'));

    expect(is_string($view))->toBeTrue();
    expect(is_string($view) && str_contains($view, "'.".DatabaseNotificationsStored::EVENT_NAME."'"))->toBeTrue();
    expect(DatabaseNotificationsStored::EVENT_NAME)->toBe('database-notifications.sent');
    expect(new DatabaseNotificationsStored([7])->broadcastAs())->toBe('database-notifications.sent');
});

it('goes to the private user channel of each recipient with an empty payload', function (): void {
    $event = new DatabaseNotificationsStored([7, 9]);
    $channels = $event->broadcastOn();

    expect($channels)->toHaveCount(2);
    expect($channels[0])->toBeInstanceOf(PrivateChannel::class);
    expect((string) $channels[0])->toBe('private-user.7');
    expect((string) $channels[1])->toBe('private-user.9');
    expect($event->broadcastWith())->toBe([]);
});

it('uses the channel the bell of the panel listens on and that the user channel authorises', function (): void {
    Filament::setCurrentPanel('tabulator');
    $tabulator = NotificationWorld::actor(Role::Tabulator);
    $other = NotificationWorld::actor(Role::Tabulator);
    $id = (int) $tabulator->toActorData()->id;
    $otherId = (int) $other->toActorData()->id;
    actingAs($tabulator);

    $bell = Livewire::test(DatabaseNotifications::class)->instance();

    expect($bell instanceof DatabaseNotifications)->toBeTrue();

    if ($bell instanceof DatabaseNotifications) {
        expect($bell->getBroadcastChannel())->toBe(ChannelName::user($id));
    }

    expect(resolve(UserChannel::class)->join($tabulator, (string) $id))->toBeTrue();
    expect(resolve(UserChannel::class)->join($tabulator, (string) $otherId))->toBeFalse();
});

it('broadcasts the refresh on the user channel of the recipient once the rows are stored', function (): void {
    $world = MatrixWorld::create();
    $recorder = NotificationWorld::recordBroadcasts();
    $plan = Plans::plan(Plans::compose($world->event('result_approved')), 'tabulator');

    resolve(StoreDatabaseNotificationsAction::class)->execute($plan, 1);

    expect($recorder->sent)->toHaveCount(1);
    expect($recorder->sent[0]['event'])->toBe('database-notifications.sent');
    expect($recorder->sent[0]['channels'])->toBe(['private-user.'.$world->tabulator]);
});
