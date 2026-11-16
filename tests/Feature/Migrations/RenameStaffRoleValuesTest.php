<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Testing\PendingCommand;

use function Pest\Laravel\artisan;

const RENAME_STAFF_ROLES_MIGRATION = 'database/migrations/2026_11_08_181246_rename_staff_role_values_in_users_table.php';

const DEMOTE_SUPER_ADMINS_MIGRATION = 'database/migrations/2026_11_09_141827_demote_super_admins_before_staff_role_rollback.php';

function runRoleMigration(string $command, string $migration = RENAME_STAFF_ROLES_MIGRATION): void
{
    $pending = artisan($command, ['--path' => base_path($migration), '--realpath' => true]);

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
    runRoleMigration('migrate:rollback');

    $ids = [
        'a@example.test' => insertAccount('a@example.test', 'jpg_admin'),
        'b@example.test' => insertAccount('b@example.test', 'ssg_officer'),
        'c@example.test' => insertAccount('c@example.test', 'coa_member'),
        'd@example.test' => insertAccount('d@example.test', 'tvp_staff'),
        'e@example.test' => insertAccount('e@example.test', 'volunteer'),
    ];

    runRoleMigration('migrate');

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

    runRoleMigration('migrate:rollback');

    expect(storedRolesByEmail())->toBe([
        'a@example.test' => 'jpg_admin',
        'b@example.test' => 'ssg_officer',
        'c@example.test' => 'coa_member',
        'd@example.test' => 'tvp_staff',
        'e@example.test' => 'volunteer',
    ]);

    runRoleMigration('migrate');
});

it('demotes a super administrator to an administrator before the roles move back', function (): void {
    insertAccount('a@example.test', 'super_admin');
    insertAccount('b@example.test', 'admin');

    runRoleMigration('migrate:rollback', DEMOTE_SUPER_ADMINS_MIGRATION);
    runRoleMigration('migrate:rollback');

    expect(storedRolesByEmail())->toBe([
        'a@example.test' => 'jpg_admin',
        'b@example.test' => 'jpg_admin',
    ]);

    runRoleMigration('migrate');
    runRoleMigration('migrate', DEMOTE_SUPER_ADMINS_MIGRATION);
});
