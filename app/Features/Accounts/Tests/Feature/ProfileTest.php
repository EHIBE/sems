<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    Support::bindDepartments();
});

it('returns the profile, department and abilities of the token holder', function (): void {
    $departmentId = Support::department('CEAT');
    $volunteer = User::factory()->volunteer()->inDepartment($departmentId)->create(['username' => 'vic', 'name' => 'Vic Reyes']);

    Support::get('/api/v1/me', Support::token($volunteer))
        ->assertOk()
        ->assertExactJson([
            'kind' => 'user',
            'id' => $volunteer->id,
            'name' => 'Vic Reyes',
            'username' => 'vic',
            'role' => 'volunteer',
            'department' => ['id' => $departmentId, 'code' => 'CEAT', 'name' => 'CEAT College', 'team_name' => 'CEAT Team'],
            'must_change_password' => false,
            'abilities' => ['volunteer'],
        ]);
});

it('returns a null department for a volunteer without one', function (): void {
    $volunteer = User::factory()->volunteer()->create();

    Support::get('/api/v1/me', Support::token($volunteer))->assertOk()->assertJsonPath('department', null);
});

it('reports that the password must be changed', function (): void {
    $volunteer = User::factory()->volunteer()->mustChangePassword()->create();

    Support::get('/api/v1/me', Support::token($volunteer))->assertOk()->assertJsonPath('must_change_password', true);
});

it('never exposes the email, password hash or remember token', function (): void {
    $volunteer = User::factory()->volunteer()->create(['email' => 'vic@example.test']);

    $response = Support::get('/api/v1/me', Support::token($volunteer))->assertOk();

    expect($response->getContent())->not->toContain('vic@example.test')
        ->and($response->getContent())->not->toContain('"password"')
        ->and($response->getContent())->not->toContain('"email"')
        ->and($response->getContent())->not->toContain('remember_token');
});

it('answers a request without a token with an unauthenticated problem', function (): void {
    Support::get('/api/v1/me')
        ->assertUnauthorized()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('type', 'https://sems.example/problems/unauthenticated');
});

it('answers a malformed or unknown token with an unauthenticated problem', function (string $token): void {
    Support::get('/api/v1/me', $token)
        ->assertUnauthorized()
        ->assertJsonPath('type', 'https://sems.example/problems/unauthenticated');
})->with(['garbage' => 'garbage', 'unknown id' => '999|sems_unknown', 'wrong secret' => '1|sems_wrong']);

it('refuses an expired token', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $token = Support::token($volunteer, ['volunteer'], CarbonImmutable::now()->subMinute());

    Support::get('/api/v1/me', $token)->assertUnauthorized();
});

it('refuses the token of a soft-deleted account', function (): void {
    $volunteer = User::factory()->volunteer()->create();
    $token = Support::token($volunteer);
    $volunteer->delete();

    Support::get('/api/v1/me', $token)->assertUnauthorized();
});
