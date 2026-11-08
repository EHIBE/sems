<?php

declare(strict_types=1);

use App\Features\Notifications\Broadcasting\AdminChannel;
use App\Features\Notifications\Broadcasting\JudgeChannel;
use App\Features\Notifications\Broadcasting\OrganizerChannel;
use App\Features\Notifications\Broadcasting\PublicationChannel;
use App\Features\Notifications\Broadcasting\TabulatorChannel;
use App\Features\Notifications\Broadcasting\UserChannel;
use App\Features\Notifications\Tests\Support\NotificationWorld;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\JudgingSetupFactory;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\withToken;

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
function notificationsAuthPayload(string $channel): array
{
    return ['socket_id' => '1234.5678', 'channel_name' => 'private-'.$channel];
}

it('registers one authorisation route that takes the web session and the sanctum token', function (): void {
    $found = [];

    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (str_ends_with($route->uri(), 'broadcasting/auth')) {
            $found[] = $route;
        }
    }

    expect($found)->toHaveCount(1);
    expect($found[0]->uri())->toBe('broadcasting/auth');
    expect($found[0]->methods())->toContain('GET', 'POST');
    expect($found[0]->gatherMiddleware())->toContain('web', 'auth:web,sanctum');
});

it('has no second authorisation route under the api prefix', function (): void {
    $editionId = NotificationWorld::edition();
    $volunteer = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    withToken($volunteer->plainText)
        ->postJson('/api/v1/broadcasting/auth', notificationsAuthPayload('role.tabulator.'.$editionId))
        ->assertNotFound();
});

it('registers the six channel patterns of docs/12 through routes/channels.php', function (): void {
    $patterns = Broadcast::getChannels()->keys()->all();
    sort($patterns);

    expect($patterns)->toBe([
        JudgeChannel::PATTERN,
        AdminChannel::PATTERN,
        OrganizerChannel::PATTERN,
        PublicationChannel::PATTERN,
        TabulatorChannel::PATTERN,
        UserChannel::PATTERN,
    ]);
});

it('authorises a staff session for the private channel of the role and edition', function (): void {
    $editionId = NotificationWorld::edition();
    actingAs(NotificationWorld::actor(Role::Tabulator));

    $response = postJson('/broadcasting/auth', notificationsAuthPayload('role.tabulator.'.$editionId));

    $response->assertOk();

    $signature = $response->json('auth');

    expect(is_string($signature) && str_starts_with($signature, 'spike-key:'))->toBeTrue();
});

it('answers the Echo handshake with a GET as well', function (): void {
    $editionId = NotificationWorld::edition();
    actingAs(NotificationWorld::actor(Role::Organizer));

    getJson('/broadcasting/auth?'.http_build_query(notificationsAuthPayload('role.organizer.'.$editionId)))->assertOk();
});

it('refuses a staff session for the channel of another role', function (string $channel): void {
    $editionId = NotificationWorld::edition();
    actingAs(NotificationWorld::actor(Role::Publication));

    postJson('/broadcasting/auth', notificationsAuthPayload(str_replace('{edition}', (string) $editionId, $channel)))->assertForbidden();
})->with(['role.tabulator.{edition}', 'role.organizer.{edition}', 'role.admin']);

it('refuses a guest', function (): void {
    $editionId = NotificationWorld::edition();

    postJson('/broadcasting/auth', notificationsAuthPayload('role.tabulator.'.$editionId))->assertUnauthorized();
});

it('authorises a volunteer bearer token for the own user channel only', function (): void {
    $volunteer = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);
    $other = NotificationWorld::user(Role::Volunteer);

    withToken($volunteer->plainText)->postJson('/broadcasting/auth', notificationsAuthPayload('user.'.$volunteer->ownerId))
        ->assertOk()
        ->assertJsonStructure(['auth']);
    withToken($volunteer->plainText)->postJson('/broadcasting/auth', notificationsAuthPayload('user.'.$other))->assertForbidden();
});

it('refuses a volunteer bearer token on every staff channel', function (string $channel): void {
    $editionId = NotificationWorld::edition();
    $volunteer = NotificationWorld::token(Role::Volunteer, [TokenAbilities::VOLUNTEER]);

    withToken($volunteer->plainText)
        ->postJson('/broadcasting/auth', notificationsAuthPayload(str_replace('{edition}', (string) $editionId, $channel)))
        ->assertForbidden();
})->with(['role.tabulator.{edition}', 'role.organizer.{edition}', 'role.publication.{edition}', 'role.admin']);

it('authorises a judge bearer token for the channel of the own seat of the event of the token', function (): void {
    $editionId = NotificationWorld::edition();
    $eventId = NotificationWorld::event($editionId, 'Debate');
    $otherEventId = NotificationWorld::event($editionId, 'Quiz');
    $judge = JudgeFactory::new()->createOne();
    $other = JudgeFactory::new()->createOne();
    $seat = JudgeAssignmentFactory::new()
        ->forSetup(JudgingSetupFactory::new()->forEvent($eventId)->createOne()->id)
        ->forJudge($judge->id)
        ->createOne();
    $otherSeat = JudgeAssignmentFactory::new()
        ->forSetup(JudgingSetupFactory::new()->forEvent($otherEventId)->createOne()->id)
        ->forJudge($other->id)
        ->createOne();
    $token = $judge->createToken('judge', [TokenAbilities::judgeEvent($eventId)])->plainTextToken;

    withToken($token)->postJson('/broadcasting/auth', notificationsAuthPayload('judge.'.$seat->id))->assertOk();
    withToken($token)->postJson('/broadcasting/auth', notificationsAuthPayload('judge.'.$otherSeat->id))->assertForbidden();
    withToken($token)->postJson('/broadcasting/auth', notificationsAuthPayload('user.'.$judge->id))->assertForbidden();
});

it('refuses a request without a token or with an unknown token', function (): void {
    postJson('/broadcasting/auth', notificationsAuthPayload('role.admin'))->assertUnauthorized();
    withToken('1|unknown-token')->postJson('/broadcasting/auth', notificationsAuthPayload('role.admin'))->assertUnauthorized();
});
