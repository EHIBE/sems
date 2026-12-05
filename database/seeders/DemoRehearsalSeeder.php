<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Accounts\Actions\CreateStaffUserAction;
use App\Features\Accounts\Actions\CreateVolunteerAction;
use App\Features\Accounts\DTOs\CreatedAccountData;
use App\Features\Accounts\DTOs\NewStaffUserData;
use App\Features\Accounts\DTOs\NewVolunteerData;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Venue;
use App\Features\Editions\Actions\CreateRehearsalEditionAction;
use App\Features\Editions\DTOs\CreateRehearsalEditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Actions\AssignVolunteersAction;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\CreateJudgingSetupAction;
use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Models\Round;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\ActorKind;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class DemoRehearsalSeeder extends Seeder
{
    private const string EDITION_NAME = 'SEMS rehearsal';

    private const array STAFF = [
        ['role' => Role::Admin, 'username' => 'rehearsal.jpg', 'name' => 'Rehearsal JPG Admin'],
        ['role' => Role::Organizer, 'username' => 'rehearsal.ssg', 'name' => 'Rehearsal SSG Officer'],
        ['role' => Role::Tabulator, 'username' => 'rehearsal.coa', 'name' => 'Rehearsal COA Member'],
        ['role' => Role::Publication, 'username' => 'rehearsal.tvp', 'name' => 'Rehearsal TVP Staff'],
    ];

    private const array EVENTS = [
        ['name' => 'Rehearsal Basketball', 'category' => 'sports', 'venue' => 'Covered Area 1', 'hour' => 14, 'volunteer' => 'rehearsal.vol1'],
        ['name' => 'Rehearsal Volleyball', 'category' => 'sports', 'venue' => 'Covered Area 2', 'hour' => 15, 'volunteer' => 'rehearsal.vol2'],
        ['name' => 'Rehearsal Chess', 'category' => 'academic', 'venue' => 'Library', 'hour' => 13, 'volunteer' => 'rehearsal.vol3'],
        ['name' => 'Rehearsal Quiz Bee', 'category' => 'academic', 'venue' => 'Auditorium', 'hour' => 16, 'volunteer' => 'rehearsal.vol4'],
        ['name' => 'Rehearsal Dance Showdown', 'category' => 'socio-cultural', 'venue' => 'Auditorium', 'hour' => 18, 'volunteer' => 'rehearsal.vol5'],
    ];

    private const array POINTS_TENTHS = [100, 80, 60, 40, 20];

    private const array VOLUNTEERS = [
        'rehearsal.vol1' => 'Rehearsal Volunteer One',
        'rehearsal.vol2' => 'Rehearsal Volunteer Two',
        'rehearsal.vol3' => 'Rehearsal Volunteer Three',
        'rehearsal.vol4' => 'Rehearsal Volunteer Four',
        'rehearsal.vol5' => 'Rehearsal Volunteer Five',
    ];

    private const array JUDGES = [
        ['handle' => 'RHS-J01', 'name' => 'Rehearsal Judge One'],
        ['handle' => 'RHS-J02', 'name' => 'Rehearsal Judge Two'],
        ['handle' => 'RHS-J03', 'name' => 'Rehearsal Judge Three'],
    ];

    private const array CRITERIA = [
        ['name' => 'Poise', 'weightHundredths' => 3000],
        ['name' => 'Talent', 'weightHundredths' => 4000],
        ['name' => 'Delivery', 'weightHundredths' => 3000],
    ];

    /**
     * @var list<array<int, string>>
     */
    private array $credentials = [];

    public function run(): void
    {
        if (Edition::query()->where('kind', EditionKind::Rehearsal->value)->exists()) {
            $this->command->warn('A rehearsal edition already exists. Run sems:rehearsal:reset to clear its results instead.');

            return;
        }

        DB::transaction(function (): void {
            $this->seed();
        });

        $this->command->info('Rehearsal edition "'.self::EDITION_NAME.'" seeded. Generated credentials (shown once, never stored):');
        $this->command->table(['Account', 'Username or handle', 'Secret'], $this->credentials);
        $this->command->warn('These accounts keep working after sems:rehearsal:reset. Deactivate them when the rehearsal is over.');
    }

    private function seed(): void
    {
        $system = ActorData::system();
        $staff = $this->createStaff($system);
        $organizer = $this->actor($staff['rehearsal.ssg'], Role::Organizer, 'Rehearsal SSG Officer');
        $tabulator = $this->actor($staff['rehearsal.coa'], Role::Tabulator, 'Rehearsal COA Member');
        $volunteers = $this->createVolunteers($system);

        $today = CarbonImmutable::now('Asia/Manila')->startOfDay();
        $edition = resolve(CreateRehearsalEditionAction::class)->execute($organizer, new CreateRehearsalEditionData(
            self::EDITION_NAME,
            (int) $today->format('Y'),
            $today,
            $today->addDays(3),
            2,
        ));

        $this->seedRankEvents($organizer, $tabulator, $edition->edition->id, $today, $volunteers);
        $this->seedJudgedEvent($system, $organizer, $tabulator, $edition->edition->id, $today, $volunteers);
    }

    /**
     * @return array<string, int>
     */
    private function createStaff(ActorData $system): array
    {
        $ids = [];

        foreach (self::STAFF as $row) {
            $created = resolve(CreateStaffUserAction::class)->execute($system, new NewStaffUserData(
                $row['name'],
                $row['username'],
                $row['username'].'@rehearsal.example.test',
                $row['role'],
            ));

            $ids[$row['username']] = $created->userId;
            $this->remember($row['role']->label(), $created);
        }

        return $ids;
    }

    /**
     * @return array<string, int>
     */
    private function createVolunteers(ActorData $system): array
    {
        $ids = [];

        foreach (self::VOLUNTEERS as $username => $name) {
            $created = resolve(CreateVolunteerAction::class)->execute($system, new NewVolunteerData($name, $username));

            $ids[$username] = $created->userId;
            $this->remember('Volunteer', $created);
        }

        return $ids;
    }

    /**
     * @param  array<string, int>  $volunteers
     */
    private function seedRankEvents(ActorData $organizer, ActorData $tabulator, int $editionId, CarbonImmutable $today, array $volunteers): void
    {
        foreach (self::EVENTS as $row) {
            $event = resolve(SaveEventAction::class)->execute($organizer, new SaveEventData(
                null,
                $editionId,
                $this->categoryId($row['category']),
                $row['name'],
                ScoringFormat::RankPoints,
                true,
                false,
                TiePolicy::Average,
                ForfeitPolicy::CloseGap,
                RoundRule::None,
                null,
            ));

            $startsAt = $today->setTime($row['hour'], 0);

            resolve(SaveSessionAction::class)->execute($organizer, new SaveSessionData(
                null,
                $event->id,
                $this->venueId($row['venue']),
                $startsAt,
                $startsAt->addHours(2),
                null,
                '1',
            ));

            $rows = [];

            foreach (self::POINTS_TENTHS as $index => $tenths) {
                $rows[] = new PointsRowData($index + 1, $tenths);
            }

            resolve(SavePointsTableAction::class)->execute($organizer, new SavePointsTableData($event->id, $rows));

            resolve(AssignVolunteersAction::class)->execute($tabulator, new AssignVolunteersData(
                $event->id,
                [new VolunteerInputData($volunteers[$row['volunteer']], true)],
            ));
        }
    }

    /**
     * @param  array<string, int>  $volunteers
     */
    private function seedJudgedEvent(ActorData $system, ActorData $organizer, ActorData $tabulator, int $editionId, CarbonImmutable $today, array $volunteers): void
    {
        $event = resolve(SaveEventAction::class)->execute($organizer, new SaveEventData(
            null,
            $editionId,
            $this->categoryId('socio-cultural'),
            'Rehearsal Hiyas',
            ScoringFormat::Rubric,
            true,
            true,
            TiePolicy::Average,
            ForfeitPolicy::CloseGap,
            RoundRule::None,
            null,
        ));

        $startsAt = $today->setTime(19, 0);

        resolve(SaveSessionAction::class)->execute($organizer, new SaveSessionData(
            null,
            $event->id,
            $this->venueId('Auditorium'),
            $startsAt,
            $startsAt->addHours(3),
            null,
            '2',
        ));

        $rows = [];

        foreach (self::POINTS_TENTHS as $index => $tenths) {
            $rows[] = new PointsRowData($index + 1, $tenths);
        }

        resolve(SavePointsTableAction::class)->execute($organizer, new SavePointsTableData($event->id, $rows));

        Round::query()->create([
            'event_id' => $event->id,
            'name' => 'Final round',
            'sequence' => 1,
            'kind' => RoundKind::Judged,
        ]);

        resolve(AssignVolunteersAction::class)->execute($tabulator, new AssignVolunteersData(
            $event->id,
            [new VolunteerInputData($volunteers['rehearsal.vol1'], true)],
        ));

        resolve(CreateJudgingSetupAction::class)->execute($system, $editionId, $event->id);

        $criteria = [];

        foreach (self::CRITERIA as $criterion) {
            $criteria[] = new CriterionInputData(null, $criterion['name'], $criterion['weightHundredths']);
        }

        resolve(SaveJudgingSetupAction::class)->execute($organizer, new SaveJudgingSetupData(
            $event->id,
            JudgeMethod::Average,
            new ScaleData(0, 100000, 500, isScoredOutOfWeight: true),
            $criteria,
        ));

        foreach (self::JUDGES as $judge) {
            $issued = resolve(AssignJudgeAction::class)->execute($organizer, new AssignJudgeData(
                $event->id,
                $judge['handle'],
                $judge['name'],
                'Rehearsal panel',
            ));

            $this->credentials[] = ['Judge', $issued->handle, $issued->pin];
        }
    }

    private function remember(string $label, CreatedAccountData $created): void
    {
        $this->credentials[] = [$label, $created->username, $created->initialPassword];
    }

    private function actor(int $userId, Role $role, string $name): ActorData
    {
        return new ActorData(ActorKind::User, $userId, $role, $name);
    }

    private function categoryId(string $slug): int
    {
        $category = Category::query()->where('slug', $slug)->first();

        return $category instanceof Category ? $category->id : throw new RuntimeException('Run the reference seeders first: category '.$slug.' is missing.');
    }

    private function venueId(string $name): int
    {
        $venue = Venue::query()->where('name', $name)->first();

        return $venue instanceof Venue ? $venue->id : throw new RuntimeException('Run the reference seeders first: venue '.$name.' is missing.');
    }
}
