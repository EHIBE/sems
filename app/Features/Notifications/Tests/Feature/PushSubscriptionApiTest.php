<?php

declare(strict_types=1);

use App\Features\Notifications\Actions\SubscribePushAction;
use App\Features\Notifications\DTOs\SubscribePushData;
use App\Features\Notifications\Models\PushSubscription;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use Database\Factories\PushSubscriptionFactory;
use Illuminate\Support\Facades\DB;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

/**
 * @return array{endpoint: string, keys: array{p256dh: string, auth: string}}
 */
function pushBody(string $endpoint = 'https://fcm.googleapis.com/device-1'): array
{
    return ['endpoint' => $endpoint, 'keys' => ['p256dh' => str_repeat('B', 87), 'auth' => str_repeat('a', 22)]];
}

it('subscribes a volunteer device once, answers 201 then 200, and keeps the endpoint out of the audit row', function (): void {
    $token = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    $first = withToken($token->plainText)->postJson('/api/v1/volunteer/push-subscriptions', pushBody());
    $second = withToken($token->plainText)->postJson('/api/v1/volunteer/push-subscriptions', pushBody());

    $first->assertCreated()->assertExactJson(['id' => $first->json('id')]);
    $second->assertOk();
    expect(PushSubscription::query()->where('user_id', $token->ownerId)->count())->toBe(1);

    $audit = DB::table('audit_log')->where('action', 'push.subscribed')->get();

    $logged = (string) json_encode($audit);
    $stored = DB::table('push_subscriptions')->value('endpoint');

    expect($audit)->toHaveCount(1)
        ->and(str_contains($logged, 'fcm.googleapis.com'))->toBeFalse()
        ->and(str_contains($logged, str_repeat('B', 87)))->toBeFalse()
        ->and(is_string($stored) && str_contains($stored, 'fcm.googleapis.com'))->toBeFalse();
});

it('refuses an endpoint that is not https and keys of the wrong shape', function (array $body): void {
    $token = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    withToken($token->plainText)->postJson('/api/v1/volunteer/push-subscriptions', $body)->assertUnprocessable();
    expect(PushSubscription::query()->count())->toBe(0);
})->with([
    'http endpoint' => [pushBody('http://fcm.googleapis.com/a')],
    'no keys' => [['endpoint' => 'https://fcm.googleapis.com/a']],
    'short key' => [['endpoint' => 'https://fcm.googleapis.com/a', 'keys' => ['p256dh' => 'abc', 'auth' => str_repeat('a', 22)]]],
    'internal host' => [pushBody('https://127.0.0.1/a')],
    'host that is not a push service' => [pushBody('https://evil.example/a')],
    'push service on another port' => [pushBody('https://fcm.googleapis.com:8443/a')],
    'key that is not a curve point' => [['endpoint' => 'https://fcm.googleapis.com/a', 'keys' => ['p256dh' => str_repeat('A', 87), 'auth' => str_repeat('a', 22)]]],
    'bad auth' => [['endpoint' => 'https://fcm.googleapis.com/a', 'keys' => ['p256dh' => str_repeat('B', 87), 'auth' => '!!!']]],
]);

it('keeps at most ten devices for a user and drops the oldest', function (): void {
    $actor = NotificationWorld::actor(Role::Volunteer);
    $action = resolve(SubscribePushAction::class);

    for ($i = 1; $i <= SubscribePushAction::MAX_DEVICES + 2; $i++) {
        $action->execute($actor->toActorData(), new SubscribePushData('https://fcm.googleapis.com/d'.$i, str_repeat('B', 87), str_repeat('a', 22)));
    }

    expect(PushSubscription::query()->where('user_id', $actor->toActorData()->id)->count())->toBe(SubscribePushAction::MAX_DEVICES)
        ->and(PushSubscription::query()->where('endpoint_hash', PushSubscription::hashOf('https://fcm.googleapis.com/d1'))->exists())->toBeFalse();
});

it('moves a device to the user who subscribes on it last', function (): void {
    $other = PushSubscriptionFactory::new()->atEndpoint('https://fcm.googleapis.com/shared')->createOne();
    $token = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    withToken($token->plainText)->postJson('/api/v1/volunteer/push-subscriptions', pushBody('https://fcm.googleapis.com/shared'))->assertCreated();

    expect(PushSubscription::query()->pluck('user_id')->all())->toBe([$token->ownerId])
        ->and(PushSubscription::query()->whereKey($other->id)->exists())->toBeFalse();
});

it('unsubscribes only the own device and answers 204 whether or not it exists', function (): void {
    $token = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);
    $theirs = PushSubscriptionFactory::new()->atEndpoint('https://fcm.googleapis.com/theirs')->createOne();
    withToken($token->plainText)->postJson('/api/v1/volunteer/push-subscriptions', pushBody())->assertCreated();

    withToken($token->plainText)->deleteJson('/api/v1/volunteer/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/device-1'])->assertNoContent();
    withToken($token->plainText)->deleteJson('/api/v1/volunteer/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/device-1'])->assertNoContent();
    withToken($token->plainText)->deleteJson('/api/v1/volunteer/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/theirs'])->assertNoContent();

    expect(PushSubscription::query()->pluck('id')->all())->toBe([$theirs->id])
        ->and(DB::table('audit_log')->where('action', 'push.unsubscribed')->count())->toBe(1);
});

it('refuses a guest and a token that is not a volunteer token', function (): void {
    postJson('/api/v1/volunteer/push-subscriptions', pushBody())->assertUnauthorized();
    deleteJson('/api/v1/volunteer/push-subscriptions', ['endpoint' => 'https://fcm.googleapis.com/a'])->assertUnauthorized();

    $judge = NotificationWorld::token(Role::Volunteer, [TokenAbilities::judgeEvent(1)]);

    withToken($judge->plainText)->postJson('/api/v1/volunteer/push-subscriptions', pushBody())->assertForbidden();
});

it('shows the public key only when the keys are configured', function (): void {
    getJson('/api/v1/volunteer/push-key')->assertUnauthorized();
    $token = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    config(['services.webpush' => ['public_key' => '', 'private_key' => '', 'subject' => '']]);
    withToken($token->plainText)->getJson('/api/v1/volunteer/push-key')->assertOk()->assertExactJson(['public_key' => null]);

    config(['services.webpush' => ['public_key' => 'PUBKEY', 'private_key' => 'PRIV', 'subject' => 'mailto:ops@example.test']]);
    withToken($token->plainText)->getJson('/api/v1/volunteer/push-key')->assertOk()->assertExactJson(['public_key' => 'PUBKEY']);
});
