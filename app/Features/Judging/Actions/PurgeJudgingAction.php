<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Shared\Media\PhotoStore;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Database\Connection;

#[PurgeOrder(16)]
final readonly class PurgeJudgingAction implements RehearsalPurger
{
    private const int CHUNK_SIZE = 500;

    public function __construct(
        private EventCatalog $events,
        private ResultVersions $versions,
        private PhotoStore $photos,
        private Connection $database,
    ) {}

    public function execute(int $editionId): void
    {
        foreach (array_chunk(array_values($this->events->allIdsForEdition($editionId)), self::CHUNK_SIZE) as $eventIds) {
            $this->purge($eventIds);
        }
    }

    /**
     * @param  list<int>  $eventIds
     */
    private function purge(array $eventIds): void
    {
        foreach (array_chunk(array_values($this->versions->idsForEvents($eventIds)), self::CHUNK_SIZE) as $versionIds) {
            Tabulation::query()->whereIn('result_version_id', $versionIds)->delete();
        }

        foreach (array_chunk($this->assignmentIds($eventIds), self::CHUNK_SIZE) as $assignmentIds) {
            $this->purgeAssignments($assignmentIds);
        }
    }

    /**
     * @param  list<int>  $assignmentIds
     */
    private function purgeAssignments(array $assignmentIds): void
    {
        $files = [];

        foreach (JudgeTallyPhoto::query()->whereIn('judge_assignment_id', $assignmentIds)->get(['id', 'disk', 'path']) as $photo) {
            $files[] = [$photo->disk, $photo->path];
        }

        JudgeTallyPhoto::query()->whereIn('judge_assignment_id', $assignmentIds)->delete();
        UnlockRequest::query()->whereIn('judge_assignment_id', $assignmentIds)->delete();
        JudgeRoundLock::query()->whereIn('judge_assignment_id', $assignmentIds)->delete();
        JudgeScore::query()->whereIn('judge_assignment_id', $assignmentIds)->delete();

        $this->database->afterCommit(function () use ($files): void {
            foreach ($files as [$disk, $path]) {
                $this->photos->delete($disk, $path);
            }
        });
    }

    /**
     * @param  list<int>  $eventIds
     * @return list<int>
     */
    private function assignmentIds(array $eventIds): array
    {
        $setupIds = array_values(JudgingSetup::query()
            ->whereIn('event_id', $eventIds)
            ->get(['id', 'event_id'])
            ->map(static fn (JudgingSetup $setup): int => $setup->id)
            ->all());

        if ($setupIds === []) {
            return [];
        }

        return array_values(JudgeAssignment::query()
            ->whereIn('judging_setup_id', $setupIds)
            ->get(['id', 'judging_setup_id'])
            ->map(static fn (JudgeAssignment $assignment): int => $assignment->id)
            ->all());
    }
}
