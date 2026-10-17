<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Features\Accounts\Tests\Support\CountingHasher;
use Illuminate\Contracts\Hashing\Hasher;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\withServerVariables;

beforeEach(function (): void {
    Support::bindDepartments();
    Support::freezeClock();
});

it('issues a volunteer token that expires after 14 days and returns the profile', function (): void {
    $departmentId = Support::department('BC');
    $volunteer = User::factory()->volunteer()->inDepartment($departmentId)->create(['username' => 'vic', 'name' => 'Vic Reyes']);

    $response = Support::post('/api/v1/auth/volunteer/login', ['username' => 'Vic', 'password' => 'password']);

    $response->assertOk()
        ->assertJsonPath('abilities', ['volunteer'])
        ->assertJsonPath('expires_at', '2026-12-15T16:00:00+08:00')
        ->assertJsonPath('user.id', $volunteer->id)
        ->assertJsonPath('user.username', 'vic')
        ->assertJsonPath('user.role', 'volunteer')
        ->assertJsonPath('user.department.code', 'BC')
        ->assertJsonPath('user.must_change_password', false);

    assertDatabaseHas('personal_access_tokens', [
        'tokenable_id' => $volunteer->id,
        'abilities' => '["volunteer"]',
        'expires_at' => '2026-12-15 08:00:00',
    ]);
});

it('returns a token that authenticates the volunteer on the next call', function (): void {
    User::factory()->volunteer()->create(['username' => 'vic']);

    $token = Support::plainToken(Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password']));

    expect($token)->toContain('|sems_');

    Support::get('/api/v1/me', $token)->assertOk()->assertJsonPath('username', 'vic');
});

it('never exposes the password hash or any other user field in the login response', function (): void {
    User::factory()->volunteer()->create(['username' => 'vic']);

    $response = Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password']);

    /** @var array<string, mixed> $body */
    $body = $response->json();
    /** @var array<string, mixed> $user */
    $user = $response->json('user');

    expect(array_keys($body))->toBe(['token', 'expires_at', 'abilities', 'user']);
    expect(array_keys($user))->toBe(['kind', 'id', 'name', 'username', 'role', 'department', 'must_change_password']);
});

it('lets a volunteer who must change the password sign in', function (): void {
    User::factory()->volunteer()->mustChangePassword()->create(['username' => 'vic']);

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.must_change_password', true);
});

it('keeps earlier tokens of the same volunteer valid when another device signs in', function (): void {
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertOk();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertOk();

    expect($volunteer->tokens()->count())->toBe(2);
});

it('answers every failed login with the same generic problem document', function (string $username, string $password): void {
    User::factory()->volunteer()->create(['username' => 'vic']);
    User::factory()->volunteer()->inactive()->create(['username' => 'ina']);
    User::factory()->coaMember()->create(['username' => 'coa.member']);
    User::factory()->volunteer()->create(['username' => 'gone'])->delete();

    Support::post('/api/v1/auth/volunteer/login', ['username' => $username, 'password' => $password])
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertExactJson([
            'type' => 'https://sems.example/problems/unauthenticated',
            'title' => 'Unauthenticated',
            'status' => 401,
            'detail' => 'The credentials are invalid.',
        ]);
})->with([
    'wrong password' => ['vic', 'not-the-password'],
    'unknown username' => ['nobody', 'password'],
    'inactive account' => ['ina', 'password'],
    'deleted account' => ['gone', 'password'],
    'staff account' => ['coa.member', 'password'],
]);

it('records a failed login with the reason and without the password', function (): void {
    $volunteer = User::factory()->volunteer()->create(['username' => 'vic']);

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'a-guess-nobody-should-log'])->assertUnauthorized();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'nobody', 'password' => 'a-guess-nobody-should-log'])->assertUnauthorized();

    $rows = Support::audit('auth.login_failed');

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['actor_type'])->toBe('system')
        ->and($rows[0]['subject_id'])->toBe($volunteer->id)
        ->and($rows[0]['reason'])->toBe('wrong_password')
        ->and($rows[0]['after'])->toBe(['username' => 'vic'])
        ->and($rows[1]['subject_id'])->toBeNull()
        ->and($rows[1]['reason'])->toBe('unknown_username')
        ->and(Support::everythingAudited())->not->toContain('a-guess-nobody-should-log');
});

it('spends one password hash on an unknown username like on a known one', function (): void {
    User::factory()->volunteer()->create(['username' => 'vic']);
    $hasher = new CountingHasher(app(Hasher::class));
    app()->instance(Hasher::class, $hasher);

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'nobody', 'password' => 'password'])->assertUnauthorized();
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'wrong'])->assertUnauthorized();

    expect($hasher->made)->toBe(1)
        ->and($hasher->checked)->toBe(1);
});

it('refuses the sixth login attempt in a minute with a rate limit problem', function (): void {
    User::factory()->volunteer()->create(['username' => 'vic']);

    foreach (range(1, 5) as $attempt) {
        Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'wrong'])->assertUnauthorized();
    }

    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/rate-limited')
        ->assertHeader('Retry-After');

    assertDatabaseCount('personal_access_tokens', 0);
});

it('counts the attempts of one username across addresses', function (): void {
    User::factory()->volunteer()->create(['username' => 'vic']);

    foreach (range(1, 5) as $attempt) {
        withServerVariables(['REMOTE_ADDR' => '10.1.0.'.$attempt]);
        Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'wrong'])->assertUnauthorized();
    }

    withServerVariables(['REMOTE_ADDR' => '10.1.0.99']);
    Support::post('/api/v1/auth/volunteer/login', ['username' => 'vic', 'password' => 'password'])->assertStatus(429);
});

it('rejects a login without a username or password as a validation problem', function (): void {
    Support::post('/api/v1/auth/volunteer/login', [])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/validation-failed')
        ->assertJsonValidationErrors(['username', 'password']);
});

it('rejects a username or password that is not a string', function (): void {
    Support::post('/api/v1/auth/volunteer/login', ['username' => ['vic'], 'password' => ['password']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['username', 'password']);
});
