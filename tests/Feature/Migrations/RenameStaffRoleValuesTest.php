<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

const RENAME_STAFF_ROLES_MIGRATION = 'database/migrations/2026_11_08_181246_rename_staff_role_values_in_users_table.php';

function runRenameStaffRoles(string $command): void
{
    $pending = artisan($command, ['--path' => base_path(RENAME_STAFF_ROLES_MIGRATION), '--realpath' => true]);

    if (! $pending instanceof PendingCommand) {
        throw new LogicException('The migration command did not run.');
    }

    $pending->assertSuccessful()->run();
}

/**
 * @return array<array-key, mixed>
 */
function storedRolesByEmail(): array
{
    return DB::table('users')->orderBy('email')->pluck('role', 'email')->all();
}

function insertAccount(string $email, string $role): int
{
    return DB::table('users')->insertGetId([
        'name' => $email,
        'username' => strtok($email, '@'),
        'email' => $email,
        'password' => 'hash-kept-as-is',
        'role' => $role,
        'active' => true,
        'must_change_password' => false,
    ]);
}

it('moves every stored staff role to its new value and keeps each account', function (): void {
    runRenameStaffRoles('migrate:rollback');

    $ids = [
        'a@example.test' => insertAccount('a@example.test', 'jpg_admin'),
        'b@example.test' => insertAccount('b@example.test', 'ssg_officer'),
        'c@example.test' => insertAccount('c@example.test', 'coa_member'),
        'd@example.test' => insertAccount('d@example.test', 'tvp_staff'),
        'e@example.test' => insertAccount('e@example.test', 'volunteer'),
    ];

    runRenameStaffRoles('migrate');

    expect(storedRolesByEmail())->toBe([
        'a@example.test' => 'admin',
        'b@example.test' => 'organizer',
        'c@example.test' => 'tabulator',
        'd@example.test' => 'publication',
        'e@example.test' => 'volunteer',
    ]);

    foreach ($ids as $email => $id) {
        expect(DB::table('users')->where('id', $id)->value('email'))->toBe($email)
            ->and(DB::table('users')->where('id', $id)->value('password'))->toBe('hash-kept-as-is');
    }
});

it('moves the roles back on rollback', function (): void {
    insertAccount('a@example.test', 'admin');
    insertAccount('b@example.test', 'organizer');
    insertAccount('c@example.test', 'tabulator');
    insertAccount('d@example.test', 'publication');
    insertAccount('e@example.test', 'volunteer');

    runRenameStaffRoles('migrate:rollback');

    expect(storedRolesByEmail())->toBe([
        'a@example.test' => 'jpg_admin',
        'b@example.test' => 'ssg_officer',
        'c@example.test' => 'coa_member',
        'd@example.test' => 'tvp_staff',
        'e@example.test' => 'volunteer',
    ]);

    runRenameStaffRoles('migrate');
});
