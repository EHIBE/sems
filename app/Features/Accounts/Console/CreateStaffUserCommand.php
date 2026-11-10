<?php

declare(strict_types=1);

namespace App\Features\Accounts\Console;

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

final class CreateStaffUserCommand extends Command
{
    protected $signature = 'sems:staff:create
        {role : One of super_admin, admin, organizer, tabulator, publication}
        {name : Full name}
        {username : Login name, lowercase letters, digits, dots, underscores and hyphens}
        {email : Work email address}';

    protected $description = 'Create a staff account and print its generated password once';

    public function handle(CreateStaffUserAction $action): int
    {
        $role = Role::tryFrom($this->stringArgument('role'));

        if ($role === null || ! $role->isStaff()) {
            $this->components->error('The role must be one of super_admin, admin, organizer, tabulator or publication.');

            return self::FAILURE;
        }

        try {
            $created = $action->execute(ActorData::system(), new NewStaffUserData(
                $this->stringArgument('name'),
                $this->stringArgument('username'),
                $this->stringArgument('email'),
                $role,
            ));
        } catch (ValidationException $validationException) {
            foreach ($validationException->validator->errors()->all() as $message) {
                $this->components->error($message);
            }

            return self::FAILURE;
        }

        $this->components->info("Created {$role->label()} account {$created->username}.");
        $this->line("Initial password (shown once, must be changed at first sign-in): {$created->initialPassword}");

        return self::SUCCESS;
    }

    private function stringArgument(string $name): string
    {
        $value = $this->argument($name);

        return is_string($value) ? $value : '';
    }
}
