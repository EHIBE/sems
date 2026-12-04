<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Models\User;
use App\Features\Coverage\Actions\AssignCoverageAction;
use App\Features\Coverage\Actions\SaveStaffAction;
use App\Features\Coverage\Actions\SetEditorialStatusAction;
use App\Features\Coverage\Actions\SetStaffActiveAction;
use App\Features\Coverage\DTOs\CoverageChangeData;
use App\Features\Coverage\DTOs\SaveStaffData;
use App\Features\Coverage\DTOs\SetEditorialStatusData;
use App\Features\Coverage\Enums\EditorialStatus;
use App\Features\Coverage\Enums\StaffRole;
use App\Shared\Authorization\ActorData;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final readonly class DemoCoverage
{
    public const string PUBLICATION_USERNAME = 'demo.tvp1';

    public const string POST_URL = 'https://www.facebook.com/demo.tvp/posts/1';

    public const string INACTIVE_WRITER = 'Demo Writer Four';

    private const array STAFF = [
        ['Demo Writer One', StaffRole::Writer],
        ['Demo Writer Two', StaffRole::Writer],
        ['Demo Writer Three', StaffRole::Writer],
        [self::INACTIVE_WRITER, StaffRole::Writer],
        ['Demo Photojournalist One', StaffRole::Photojournalist],
        ['Demo Photojournalist Two', StaffRole::Photojournalist],
    ];

    private const int UNCOVERED_EVERY = 4;

    public function __construct(
        private SaveStaffAction $saveStaff,
        private SetStaffActiveAction $setActive,
        private AssignCoverageAction $assign,
        private SetEditorialStatusAction $setStatus,
    ) {}

    public function seed(DemoWorld $world): void
    {
        $actor = $this->publication();
        $writers = [];
        $photojournalists = [];

        foreach (self::STAFF as [$name, $role]) {
            $staff = $this->saveStaff->execute($actor, new SaveStaffData(null, $name, $role));

            if ($name === self::INACTIVE_WRITER) {
                $this->setActive->execute($actor, $staff->id, false);
            } elseif ($role === StaffRole::Writer) {
                $writers[] = $staff->id;
            } else {
                $photojournalists[] = $staff->id;
            }
        }

        $today = $this->todaysRounds($world);

        foreach ($today as $index => $roundId) {
            if ($index % self::UNCOVERED_EVERY === self::UNCOVERED_EVERY - 1) {
                continue;
            }

            $staffIds = [$writers[$index % count($writers)], $photojournalists[$index % count($photojournalists)]];
            $this->assign->execute($actor, new CoverageChangeData([$roundId], $staffIds));
        }

        $official = DB::table('rounds')->whereIn('id', $today)->whereNotNull('official_version_id')->orderBy('starts_at')->orderBy('id')->limit(2)->pluck('id')->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)->all();

        foreach ($official as $position => $roundId) {
            $this->setStatus->execute($actor, $position === 0
                ? new SetEditorialStatusData($roundId, EditorialStatus::Posted, self::POST_URL)
                : new SetEditorialStatusData($roundId, EditorialStatus::PubmatCreated, null));
        }
    }

    /**
     * @return list<int> The rounds of today in start order
     */
    private function todaysRounds(DemoWorld $world): array
    {
        $eventIds = array_values(array_map(static fn (DemoEventRecord $record): int => $record->eventId, $world->events));

        return array_values(DB::table('rounds')
            ->whereIn('event_id', $eventIds)
            ->where('day_number', DemoScenario::TODAY_DAY)
            ->orderBy('starts_at')
            ->orderBy('id')
            ->pluck('id')
            ->map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all());
    }

    private function publication(): ActorData
    {
        $user = User::query()->where('username', self::PUBLICATION_USERNAME)->first();

        return $user instanceof User ? $user->toActorData() : throw new RuntimeException('The demo account '.self::PUBLICATION_USERNAME.' is missing.');
    }
}
