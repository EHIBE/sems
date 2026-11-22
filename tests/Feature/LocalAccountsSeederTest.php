<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Shared\Authorization\Role;
use Database\Seeders\LocalAccountsSeeder;
use Illuminate\Support\Facades\Hash;

use function Pest\Laravel\postJson;
use function Pest\Laravel\seed;

beforeEach(function (): void {
    config(['sems.local_accounts.password' => 'a-local-only-password', 'sems.local_accounts.superadmin_password' => 'a-local-only-root-password']);
});

it('creates the four staff accounts and the four volunteer accounts with the agreed logins', function (): void {
    seed(LocalAccountsSeeder::class);

    expect(User::query()->count())->toBe(9);

    $expected = [
        ['aa@aa.com', 'jpg', 'JPG', Role::Admin],
        ['bb@bb.com', 'ssg', 'SSG', Role::Organizer],
        ['cc@cc.com', 'coa', 'COA', Role::Tabulator],
        ['dd@dd.com', 'tvp', 'TVP', Role::Publication],
        ['ee@ee.com', 'volunteer1', 'Volunteer 1', Role::Volunteer],
        ['ff@ff.com', 'volunteer2', 'Volunteer 2', Role::Volunteer],
        ['gg@gg.com', 'volunteer3', 'Volunteer 3', Role::Volunteer],
        ['hh@hh.com', 'volunteer4', 'Volunteer 4', Role::Volunteer],
    ];

    foreach ($expected as [$email, $username, $name, $role]) {
        $user = User::query()->where('email', $email)->sole();

        expect($user->username)->toBe($username);
        expect($user->name)->toBe($name);
        expect($user->role)->toBe($role);
        expect($user->active)->toBeTrue();
        expect($user->must_change_password)->toBeFalse();
        expect(Hash::check('a-local-only-password', $user->password))->toBeTrue();
    }
});

it('lets a seeded volunteer sign in to the volunteer api with the username and the password', function (): void {
    seed(LocalAccountsSeeder::class);

    postJson('/api/v1/auth/volunteer/login', ['username' => 'volunteer1', 'password' => 'a-local-only-password'])
        ->assertOk()
        ->assertJsonStructure(['token']);
});

it('does not duplicate or reset accounts when it runs a second time', function (): void {
    seed(LocalAccountsSeeder::class);

    $before = User::query()->where('email', 'aa@aa.com')->sole()->password;

    config(['sems.local_accounts.password' => 'another-password']);
    seed(LocalAccountsSeeder::class);

    expect(User::query()->count())->toBe(9);
    expect(User::query()->where('email', 'aa@aa.com')->sole()->password)->toBe($before);
});

it('creates the super administrator with its own password from the environment', function (): void {
    seed(LocalAccountsSeeder::class);

    $superAdmin = User::query()->where('email', 'ehibe@ehibe.com')->sole();

    expect($superAdmin->name)->toBe('EHIBE')
        ->and($superAdmin->role)->toBe(Role::SuperAdmin)
        ->and($superAdmin->active)->toBeTrue()
        ->and($superAdmin->must_change_password)->toBeFalse()
        ->and(Hash::check('a-local-only-root-password', $superAdmin->password))->toBeTrue()
        ->and(Hash::check('a-local-only-password', $superAdmin->password))->toBeFalse();
});

it('creates nothing when no super administrator password is configured', function (): void {
    config(['sems.local_accounts.superadmin_password' => '']);

    seed(LocalAccountsSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('creates nothing when no password is configured', function (): void {
    config(['sems.local_accounts.password' => null]);

    seed(LocalAccountsSeeder::class);

    expect(User::query()->count())->toBe(0);
});

it('creates nothing outside a local environment', function (): void {
    config(['app.env' => 'production']);

    seed(LocalAccountsSeeder::class);

    expect(User::query()->count())->toBe(0);
});
