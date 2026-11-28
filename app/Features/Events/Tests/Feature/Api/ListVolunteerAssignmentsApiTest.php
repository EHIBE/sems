<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;
use App\Features\Events\Models\VolunteerAssignment;
use App\Features\Events\Tests\Support\EventsTestSupport as Support;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\UserFactory;
use Database\Factories\VenueFactory;
use Illuminate\Auth\AuthManager;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;

use function Pest\Laravel\getJson;
use function Pest\Laravel\withToken;

/**
 * @return TestResponse<Response>
 */
function assignmentsRequest(?string $token, string $query = ''): TestResponse
{
    resolve(AuthManager::class)->forgetGuards();

    $uri = '/api/v1/volunteer/assignments'.$query;

    return $token === null ? getJson($uri) : withToken($token)->getJson($uri);
}

/**
 * @return array{0: User, 1: string}
 */
function volunteerWithToken(): array
{
    $volunteer = UserFactory::new()->volunteer()->createOne();

    return [$volunteer, $volunteer->createToken('test', ['volunteer'])->plainTextToken];
}

beforeEach(function (): void {
    Support::useEdition(Support::edition());
    Support::freezeClock('2026-12-14 04:00:00');
});

it('lists the assignments of the signed-in volunteer with an allow-listed shape', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $edition = Support::edition(EditionKind::Real, EditionStatus::Active);
    Support::useEdition($edition);
    $category = CategoryFactory::new()->createOne(['name' => 'Sports']);
    $venue = VenueFactory::new()->createOne(['name' => 'Covered Area 1']);
    $event = Event::factory()->forEdition($edition->id)->inCategory($category->id)->createOne(['name' => 'Basketball']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->primary()->createOne();
    EventSession::factory()->forEvent($event->id)->startingAt('2026-12-14 06:00:00')->atVenue($venue->id)->create();

    assignmentsRequest($token)
        ->assertOk()
        ->assertExactJson(['data' => [[
            'id' => $event->id,
            'name' => 'Basketball',
            'category' => 'Sports',
            'is_primary' => true,
            'next_starts_at' => '2026-12-14T14:00:00+08:00',
            'venue' => 'Covered Area 1',
            'locked' => false,
            'rehearsal' => false,
            'whole_event' => true,
            'rounds' => [],
            'days' => 'Dec 14',
        ]]]);
});

it('marks an assignment of a rehearsal edition as rehearsal and a real one as not', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $real = Support::edition(EditionKind::Real, EditionStatus::Active, 'Real');
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Draft, 'Rehearsal');
    Support::useEdition($real, $rehearsal);
    $official = Event::factory()->forEdition($real->id)->createOne(['name' => 'Official event']);
    $practice = Event::factory()->forEdition($rehearsal->id)->createOne(['name' => 'Practice event']);
    VolunteerAssignment::factory()->forEvent($official->id)->forVolunteer($volunteer->id)->createOne();
    VolunteerAssignment::factory()->forEvent($practice->id)->forVolunteer($volunteer->id)->createOne();

    $response = assignmentsRequest($token)->assertOk();

    expect($response->json('data.*.name'))->toBe(['Official event', 'Practice event'])
        ->and($response->json('data.*.rehearsal'))->toBe([false, true]);
});

it('marks the rehearsal flag on a bucket filtered list too', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $rehearsal = Support::edition(EditionKind::Rehearsal, EditionStatus::Active, 'Rehearsal');
    Support::useEdition($rehearsal);
    $practice = Event::factory()->forEdition($rehearsal->id)->createOne(['name' => 'Practice event']);
    VolunteerAssignment::factory()->forEvent($practice->id)->forVolunteer($volunteer->id)->createOne();
    EventSession::factory()->forEvent($practice->id)->startingAt('2026-12-14 06:00:00')->create();

    assignmentsRequest($token, '?bucket=today')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Practice event')
        ->assertJsonPath('data.0.rehearsal', true);
});

it('returns the rehearsal flag as a boolean on every item', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $real = Support::edition(EditionKind::Real, EditionStatus::Draft, 'Real');
    Support::useEdition($real);

    foreach (['One', 'Two', 'Three'] as $name) {
        $event = Event::factory()->forEdition($real->id)->createOne(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
    }

    $response = assignmentsRequest($token)->assertOk();

    expect($response->json('data.*.rehearsal'))->toBe([false, false, false]);
});

it('returns an empty list for a volunteer without assignments', function (): void {
    [, $token] = volunteerWithToken();

    assignmentsRequest($token)->assertOk()->assertExactJson(['data' => []]);
});

it('returns null for the next start and the venue when nothing is scheduled', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $event = Event::factory()->createOne();
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();

    assignmentsRequest($token)
        ->assertOk()
        ->assertJsonPath('data.0.next_starts_at', null)
        ->assertJsonPath('data.0.venue', null)
        ->assertJsonPath('data.0.is_primary', false);
});

it('returns only the assignments of the token holder', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $other = UserFactory::new()->volunteer()->createOne();
    $mine = Event::factory()->createOne(['name' => 'Mine']);
    $theirs = Event::factory()->createOne(['name' => 'Theirs']);
    VolunteerAssignment::factory()->forEvent($mine->id)->forVolunteer($volunteer->id)->createOne();
    VolunteerAssignment::factory()->forEvent($theirs->id)->forVolunteer($other->id)->createOne();

    $response = assignmentsRequest($token)->assertOk();

    expect($response->json('data.*.name'))->toBe(['Mine'])
        ->and($response->getContent())->not->toContain('Theirs');
});

it('filters by bucket', function (): void {
    [$volunteer, $token] = volunteerWithToken();

    foreach ([
        'Today event' => '2026-12-14 06:00:00',
        'Upcoming event' => '2026-12-20 06:00:00',
        'Finished event' => '2026-12-10 06:00:00',
    ] as $name => $startsAt) {
        $event = Event::factory()->createOne(['name' => $name]);
        VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();
        EventSession::factory()->forEvent($event->id)->startingAt($startsAt)->create();
    }

    expect(assignmentsRequest($token, '?bucket=today')->assertOk()->json('data.*.name'))->toBe(['Today event'])
        ->and(assignmentsRequest($token, '?bucket=upcoming')->assertOk()->json('data.*.name'))->toBe(['Upcoming event'])
        ->and(assignmentsRequest($token, '?bucket=finished')->assertOk()->json('data.*.name'))->toBe(['Finished event'])
        ->and(assignmentsRequest($token)->assertOk()->json('data'))->toHaveCount(3);
});

it('shows a locked event as locked in the finished bucket', function (): void {
    [$volunteer, $token] = volunteerWithToken();
    $event = Event::factory()->locked()->createOne(['name' => 'Chess']);
    VolunteerAssignment::factory()->forEvent($event->id)->forVolunteer($volunteer->id)->createOne();

    assignmentsRequest($token, '?bucket=finished')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Chess')
        ->assertJsonPath('data.0.locked', true);
});

it('rejects an unknown bucket with a validation problem', function (string $bucket): void {
    [, $token] = volunteerWithToken();

    assignmentsRequest($token, '?bucket='.$bucket)
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/validation-failed')
        ->assertJsonPath('status', 422)
        ->assertJsonStructure(['type', 'title', 'status', 'detail', 'errors' => ['bucket']]);
})->with(['yesterday', 'TODAY', '1', '']);

it('rejects a bucket that is not a string', function (): void {
    [, $token] = volunteerWithToken();

    assignmentsRequest($token, '?bucket[]=today')->assertUnprocessable()->assertJsonValidationErrors(['bucket']);
});

it('answers a request without a token with an unauthenticated problem', function (): void {
    assignmentsRequest(null)
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/unauthenticated');
});

it('answers a malformed, expired or revoked token with an unauthenticated problem', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $expired = $volunteer->createToken('old', ['volunteer'], CarbonImmutable::now()->subMinute())->plainTextToken;
    $revoked = $volunteer->createToken('revoked', ['volunteer']);
    $revoked->accessToken->delete();

    assignmentsRequest('garbage')->assertUnauthorized();
    assignmentsRequest($expired)->assertUnauthorized();
    assignmentsRequest($revoked->plainTextToken)->assertUnauthorized();
});

it('refuses a token without the volunteer ability', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $token = $volunteer->createToken('judge', ['judge:event:1'])->plainTextToken;

    assignmentsRequest($token)
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden');
});

it('blocks a volunteer who still has to change the password', function (): void {
    $volunteer = UserFactory::new()->volunteer()->mustChangePassword()->createOne();
    $token = $volunteer->createToken('test', ['volunteer'])->plainTextToken;

    assignmentsRequest($token)
        ->assertForbidden()
        ->assertJsonPath('detail', 'password-change-required');
});

it('refuses a staff account even when its token carries the volunteer ability and audits the attempt', function (): void {
    $staff = UserFactory::new()->organizer()->createOne();
    $token = $staff->createToken('odd', ['volunteer'])->plainTextToken;

    assignmentsRequest($token)
        ->assertForbidden()
        ->assertJsonPath('type', 'https://sems.example/problems/forbidden');

    $audit = Support::audit('auth.denied');

    expect($audit)->toHaveCount(1)
        ->and($audit[0]['actor_id'])->toBe($staff->id)
        ->and($audit[0]['reason'])->toBe('events.assignments.view_own');
});

it('refuses a deactivated account', function (): void {
    $volunteer = UserFactory::new()->volunteer()->createOne();
    $token = $volunteer->createToken('test', ['volunteer'])->plainTextToken;
    $volunteer->delete();

    assignmentsRequest($token)->assertUnauthorized();
});

it('limits reads per token and answers with a rate limit problem', function (): void {
    config(['sems.rate_limits.read_per_minute' => 2]);
    [, $token] = volunteerWithToken();

    assignmentsRequest($token)->assertOk();
    assignmentsRequest($token)->assertOk();
    assignmentsRequest($token)
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Retry-After')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited');
});

it('does not use the write limiter for reads', function (): void {
    config(['sems.rate_limits.write_per_minute' => 1]);
    [, $token] = volunteerWithToken();

    assignmentsRequest($token)->assertOk();
    assignmentsRequest($token)->assertOk();
});

it('only answers GET', function (string $method): void {
    [, $token] = volunteerWithToken();
    resolve(AuthManager::class)->forgetGuards();

    withToken($token)->json($method, '/api/v1/volunteer/assignments')->assertStatus(405);
})->with(['POST', 'PUT', 'PATCH', 'DELETE']);
