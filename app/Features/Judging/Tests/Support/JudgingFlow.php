<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Judging\Actions\LockRoundAction;
use App\Features\Judging\Actions\SaveJudgeScoresAction;
use App\Features\Judging\DTOs\JudgeLockData;
use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\LockRoundData;
use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;

final class JudgingFlow
{
    /**
     * @param  list<ScoreInputData>  $scores
     */
    public static function save(Seat $seat, int $roundId, array $scores, int $revision = 1): JudgeScoresData
    {
        return resolve(SaveJudgeScoresAction::class)->execute($seat->actor(), new SaveScoresData($seat->context(), $roundId, $revision, $scores));
    }

    public static function lock(Seat $seat, int $roundId): JudgeLockData
    {
        return resolve(LockRoundAction::class)->execute($seat->actor(), new LockRoundData($seat->context(), $roundId));
    }

    /**
     * @param  list<int>  $valuesPerEntry  Thousandths in entry order, used for every criterion
     */
    public static function scoreAndLock(Scene $scene, Seat $seat, int $roundId, array $valuesPerEntry, int $revision = 1): JudgeLockData
    {
        self::save($seat, $roundId, $scene->scoresPerEntry($valuesPerEntry), $revision);

        return self::lock($seat, $roundId);
    }

    /**
     * @param  list<int>  $valuesPerEntry
     */
    public static function everyoneLocks(Scene $scene, int $roundId, array $valuesPerEntry): void
    {
        foreach ($scene->seats as $seat) {
            self::scoreAndLock($scene, $seat, $roundId, $valuesPerEntry);
        }
    }

    /**
     * @return list<ResultVersionData> Newest first
     */
    public static function versions(Scene $scene, ?int $roundId = null): array
    {
        return array_values(resolve(ResultVersions::class)->history($scene->eventId, $roundId));
    }
}
