<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Accounts\Tests\Support\AccountsTestSupport as Support;
use App\Shared\Authorization\Role;

use function Pest\Laravel\assertDatabaseCount;

it('creates the first administrator without any signed-in user and prints the password once', function (): void {
    $result = Support::runStaffCommand(['role' => 'jpg_admin', 'name' => 'Ada Admin', 'username' => 'ada', 'email' => 'ada@example.test']);

    $user = User::query()->where('username', 'ada')->firstOrFail();

    expect($result['exit'])->toBe(0)
        ->and($user->role)->toBe(Role::JpgAdmin)
        ->and($user->must_change_password)->toBeTrue()
        ->and($result['password'])->toBeString()
        ->and(Support::passwordMatches($user, (string) $result['password']))->toBeTrue();
});

it('can create two administrators so one lockout does not stop the event', function (): void {
    Support::runStaffCommand(['role' => 'jpg_admin', 'name' => 'Ada Admin', 'username' => 'ada', 'email' => 'ada@example.test']);
    Support::runStaffCommand(['role' => 'jpg_admin', 'name' => 'Bea Admin', 'username' => 'bea', 'email' => 'bea@example.test']);

    expect(User::query()->where('role', Role::JpgAdmin)->count())->toBe(2);
});

it('creates every staff role', function (string $role): void {
    $result = Support::runStaffCommand(['role' => $role, 'name' => 'Some Staff', 'username' => 'staff.one', 'email' => 'staff@example.test']);

    expect($result['exit'])->toBe(0)
        ->and(User::query()->where('role', $role)->count())->toBe(1);
})->with(['jpg_admin', 'ssg_officer', 'coa_member', 'tvp_staff']);

it('records the creation as the system actor and keeps the password out of the audit log', function (): void {
    $result = Support::runStaffCommand(['role' => 'coa_member', 'name' => 'Cora', 'username' => 'cora', 'email' => 'cora@example.test']);

    $rows = Support::audit('account.created');

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['actor_type'])->toBe('system')
        ->and($rows[0]['actor_id'])->toBeNull()
        ->and(Support::everythingAudited())->not->toContain((string) $result['password']);
});

it('refuses a role that is not a staff role', function (string $role): void {
    $result = Support::runStaffCommand(['role' => $role, 'name' => 'Vic', 'username' => 'vic', 'email' => 'vic@example.test']);

    expect($result['exit'])->toBe(1)
        ->and($result['output'])->toContain('The role must be one of')
        ->and($result['password'])->toBeNull();
    assertDatabaseCount('users', 0);
})->with(['volunteer', 'admin']);

it('reports validation problems and creates nothing', function (string $username, string $email, string $message): void {
    User::factory()->jpgAdmin()->create(['username' => 'taken', 'email' => 'taken@example.test']);

    $result = Support::runStaffCommand(['role' => 'coa_member', 'name' => 'Cora', 'username' => $username, 'email' => $email]);

    expect($result['exit'])->toBe(1)
        ->and($result['output'])->toContain($message)
        ->and($result['password'])->toBeNull();
    assertDatabaseCount('users', 1);
})->with([
    'username taken' => ['taken', 'cora@example.test', 'username'],
    'email taken' => ['cora', 'taken@example.test', 'email'],
    'bad email' => ['cora', 'nope', 'email'],
]);
