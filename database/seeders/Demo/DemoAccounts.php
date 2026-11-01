<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Department;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use RuntimeException;

final readonly class DemoAccounts
{
    public const string EMAIL_DOMAIN = '@demo.example.test';

    public function __construct(
        private CreateStaffUserAction $createStaff,
        private CreateVolunteerAction $createVolunteer,
    ) {}

    /**
     * @return list<string>
     */
    public static function usernames(): array
    {
        return [
            ...array_column(DemoScenario::STAFF, 'username'),
            ...array_column(DemoScenario::VOLUNTEERS, 'username'),
        ];
    }

    public static function anyExists(): bool
    {
        return User::withTrashed()->whereIn('username', self::usernames())->exists();
    }

    public function create(DemoCredentials $credentials): DemoCast
    {
        $system = ActorData::system();
        $staff = [];

        foreach (DemoScenario::STAFF as $row) {
            $created = $this->createStaff->execute($system, new NewStaffUserData(
                $row['name'],
                $row['username'],
                $row['username'].self::EMAIL_DOMAIN,
                $row['role'],
            ));

            $staff[$row['username']] = new ActorData(ActorKind::User, $created->userId, $row['role'], $row['name']);
            $credentials->add($row['role']->label(), $created->username, $created->initialPassword);
        }

        $volunteers = [];

        foreach (DemoScenario::VOLUNTEERS as $row) {
            $created = $this->createVolunteer->execute($system, new NewVolunteerData(
                $row['name'],
                $row['username'],
                $this->departmentId($row['department']),
            ));

            $volunteers[] = new ActorData(ActorKind::User, $created->userId, Role::Volunteer, $row['name']);
            $credentials->add('Volunteer '.$row['department'], $created->username, $created->initialPassword);
        }

        return new DemoCast(
            $staff['demo.jpg'],
            $staff['demo.ssg1'],
            [$staff['demo.coa1'], $staff['demo.coa2'], $staff['demo.coa3']],
            $volunteers,
        );
    }

    public static function load(): DemoCast
    {
        $users = User::query()->whereIn('username', self::usernames())->get()->keyBy('username');
        $actor = static function (string $username) use ($users): ActorData {
            $user = $users->get($username);

            return $user instanceof User ? $user->toActorData() : throw new RuntimeException('The demo account '.$username.' is missing. Run the DemoIntramuralsSeeder first.');
        };

        return new DemoCast(
            $actor('demo.jpg'),
            $actor('demo.ssg1'),
            [$actor('demo.coa1'), $actor('demo.coa2'), $actor('demo.coa3')],
            array_map($actor, array_column(DemoScenario::VOLUNTEERS, 'username')),
        );
    }

    private function departmentId(string $code): int
    {
        $id = Department::query()->where('code', $code)->value('id');

        return is_int($id) ? $id : throw new RuntimeException('Run the reference seeders first: department '.$code.' is missing.');
    }
}
