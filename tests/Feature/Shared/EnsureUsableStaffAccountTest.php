<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

beforeEach(function (): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'spike-key',
        'broadcasting.connections.reverb.secret' => 'spike-secret',
        'broadcasting.connections.reverb.app_id' => 'spike-app',
        'broadcasting.connections.reverb.options' => ['host' => 'localhost', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
    ]);

    require base_path('routes/channels.php');
});

/**
 * @return array{socket_id: string, channel_name: string}
 */
function usableAccountPayload(User $user): array
{
    return ['socket_id' => '1234.5678', 'channel_name' => 'private-user.'.$user->id];
}

it('lets an active staff account with its own password obtain a channel signature', function (): void {
    $user = User::factory()->coaMember()->createOne();

    actingAs($user)->postJson('/broadcasting/auth', usableAccountPayload($user))->assertOk();
});

it('refuses a deactivated account that still holds a web session', function (): void {
    $user = User::factory()->coaMember()->inactive()->createOne();

    actingAs($user)->postJson('/broadcasting/auth', usableAccountPayload($user))->assertForbidden();
});

it('refuses an account that has not changed its issued password yet', function (): void {
    $user = User::factory()->coaMember()->mustChangePassword()->createOne();

    actingAs($user)->postJson('/broadcasting/auth', usableAccountPayload($user))->assertForbidden();
});

it('answers a guest with 401 on the authorisation route', function (): void {
    postJson('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-user.1'])->assertUnauthorized();
});
