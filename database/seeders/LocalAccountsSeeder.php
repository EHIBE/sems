<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class LocalAccountsSeeder extends Seeder
{
    private const array ENVIRONMENTS = ['local', 'testing'];

    private const array SUPER_ADMIN = ['name' => 'EHIBE', 'username' => 'ehibe', 'email' => 'ehibe@ehibe.com'];

    private const array STAFF = [
        ['name' => 'JPG', 'username' => 'jpg', 'email' => 'aa@aa.com', 'role' => Role::Admin],
        ['name' => 'SSG', 'username' => 'ssg', 'email' => 'bb@bb.com', 'role' => Role::Organizer],
        ['name' => 'COA', 'username' => 'coa', 'email' => 'cc@cc.com', 'role' => Role::Tabulator],
        ['name' => 'TVP', 'username' => 'tvp', 'email' => 'dd@dd.com', 'role' => Role::Publication],
    ];

    private const array VOLUNTEERS = [
        ['name' => 'Volunteer 1', 'username' => 'volunteer1', 'email' => 'ee@ee.com'],
        ['name' => 'Volunteer 2', 'username' => 'volunteer2', 'email' => 'ff@ff.com'],
        ['name' => 'Volunteer 3', 'username' => 'volunteer3', 'email' => 'gg@gg.com'],
        ['name' => 'Volunteer 4', 'username' => 'volunteer4', 'email' => 'hh@hh.com'],
    ];

    /**
     * @var list<array<int, string>>
     */
    private array $created = [];

    public function run(): void
    {
        if (! in_array(config('app.env'), self::ENVIRONMENTS, true)) {
            $this->command->error('This seeder sets a fixed password and only runs when APP_ENV is local.');

            return;
        }

        $password = config('sems.local_accounts.password');

        if (! is_string($password) || $password === '') {
            $this->command->error('Set SEMS_LOCAL_ACCOUNTS_PASSWORD in .env first. The password is never stored in the repository.');

            return;
        }

        $superAdminPassword = config('sems.local_accounts.superadmin_password');

        if (! is_string($superAdminPassword) || $superAdminPassword === '') {
            $this->command->error('Set SEMS_SUPERADMIN_PASSWORD in .env first. The password is never stored in the repository.');

            return;
        }

        DB::transaction(function () use ($password, $superAdminPassword): void {
            $this->seedSuperAdmin($superAdminPassword);
            $this->seedAccounts($password);
        });

        if ($this->created !== []) {
            $this->command->table(['Role', 'Name', 'Username', 'Email'], $this->created);
        }

        $this->command->info('Local accounts ready. Staff sign in with the email, volunteers with the username. Never run this on a real host.');
    }

    private function seedSuperAdmin(string $password): void
    {
        $row = self::SUPER_ADMIN;

        if ($this->exists($row['username'], $row['email'])) {
            $this->command->warn("Skipped {$row['email']}: the username or the email is already in use.");

            return;
        }

        $created = resolve(CreateStaffUserAction::class)->execute(ActorData::system(), new NewStaffUserData($row['name'], $row['username'], $row['email'], Role::SuperAdmin));

        $this->fixPassword($created, Role::SuperAdmin, $row['name'], $password);
        $this->created[] = [Role::SuperAdmin->label(), $row['name'], $row['username'], $row['email']];
    }

    private function seedAccounts(string $password): void
    {
        $system = ActorData::system();

        foreach (self::STAFF as $row) {
            if ($this->exists($row['username'], $row['email'])) {
                $this->command->warn("Skipped {$row['email']}: the username or the email is already in use.");

                continue;
            }

            $created = resolve(CreateStaffUserAction::class)->execute($system, new NewStaffUserData(
                $row['name'],
                $row['username'],
                $row['email'],
                $row['role'],
            ));

            $this->fixPassword($created, $row['role'], $row['name'], $password);
            $this->created[] = [$row['role']->label(), $row['name'], $row['username'], $row['email']];
        }

        foreach (self::VOLUNTEERS as $row) {
            if ($this->exists($row['username'], $row['email'])) {
                $this->command->warn("Skipped {$row['email']}: the username or the email is already in use.");

                continue;
            }

            $created = resolve(CreateVolunteerAction::class)->execute($system, new NewVolunteerData(
                $row['name'],
                $row['username'],
                null,
                $row['email'],
            ));

            $this->fixPassword($created, Role::Volunteer, $row['name'], $password);
            $this->created[] = [Role::Volunteer->label(), $row['name'], $row['username'], $row['email']];
        }
    }

    private function fixPassword(CreatedAccountData $created, Role $role, string $name, string $password): void
    {
        resolve(ChangePasswordAction::class)->execute(
            new ActorData(ActorKind::User, $created->userId, $role, $name),
            new ChangePasswordData($created->initialPassword, $password),
        );
    }

    private function exists(string $username, string $email): bool
    {
        return User::withTrashed()
            ->where('username', $username)
            ->orWhere('email', $email)
            ->exists();
    }
}
