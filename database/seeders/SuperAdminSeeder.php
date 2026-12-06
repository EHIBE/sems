<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Accounts\Actions\ChangePasswordAction;
use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\DTOs\ChangePasswordData;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\Models\User;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Illuminate\Database\Seeder;
use RuntimeException;

final class SuperAdminSeeder extends Seeder
{
    public const array ACCOUNT = ['name' => 'EHIBE', 'username' => 'ehibe', 'email' => 'ehibe@ehibe.com'];

    public function run(): void
    {
        $password = config('sems.local_accounts.superadmin_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set SEMS_SUPERADMIN_PASSWORD in .env first. The password is never stored in the repository.');
        }

        $account = self::ACCOUNT;

        if (User::withTrashed()->where('username', $account['username'])->orWhere('email', $account['email'])->exists()) {
            $this->command->warn("Skipped {$account['email']}: the account already exists and keeps its password.");

            return;
        }

        $created = resolve(CreateStaffUserAction::class)->execute(
            ActorData::system(),
            new NewStaffUserData($account['name'], $account['username'], $account['email'], Role::SuperAdmin),
        );

        resolve(ChangePasswordAction::class)->execute(
            new ActorData(ActorKind::User, $created->userId, Role::SuperAdmin, $account['name']),
            new ChangePasswordData($created->initialPassword, $password),
        );

        $this->command->info("Created the super administrator {$account['email']}.");
    }
}
