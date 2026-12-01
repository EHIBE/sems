<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Console;

use App\Features\PublicRanking\Actions\HideStandingsOnScheduleAction;
use App\Features\PublicRanking\Actions\ReleaseDueAction;
use App\Features\PublicRanking\Actions\RevealStandingsAction;
use App\Features\PublicRanking\DTOs\ReleaseResultData;
use App\Features\PublicRanking\Enums\ReleaseOutcome;
use App\Features\PublicRanking\Exceptions\SnapshotWriteException;
use App\Shared\Authorization\ActorData;
use Illuminate\Console\Command;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Throwable;

final class ReleaseDueCommand extends Command
{
    protected $signature = 'sems:release-due';

    protected $description = 'Reveal hidden standings whose reveal time has passed, publish the final rankings whose release time has passed and rewrite the public snapshot';

    public function handle(RevealStandingsAction $reveal, HideStandingsOnScheduleAction $hide, ReleaseDueAction $action, ExceptionHandler $exceptions): int
    {
        try {
            if ($reveal->execute(ActorData::system())) {
                $this->info('Revealed the hidden public standings at their scheduled time.');
            }
        } catch (Throwable $throwable) {
            $exceptions->report($throwable);
            $this->error('The scheduled reveal failed and runs again next minute: '.$throwable->getMessage());
        }

        try {
            if ($hide->execute(ActorData::system())) {
                $this->info('Hid the public standings for the end of the day.');
            }
        } catch (Throwable $throwable) {
            $exceptions->report($throwable);
            $this->error('The scheduled hide failed and runs again next minute: '.$throwable->getMessage());
        }

        try {
            $result = $action->execute(ActorData::system());
        } catch (SnapshotWriteException $snapshotWriteException) {
            $this->error('The snapshot file could not be written: '.$snapshotWriteException->getMessage());

            return self::FAILURE;
        }

        $this->info($this->summary($result));

        return self::SUCCESS;
    }

    private function summary(ReleaseResultData $result): string
    {
        return match ($result->outcome) {
            ReleaseOutcome::Idle => 'Nothing to release.',
            ReleaseOutcome::Released => "Released {$result->versionsReleased} result(s) as snapshot version {$result->version}.",
            ReleaseOutcome::Rewritten => "Rewrote the snapshot file for version {$result->version}.",
            ReleaseOutcome::Finalized => "Marked snapshot version {$result->version} as final.",
            ReleaseOutcome::Republished => "Republished snapshot version {$result->version} with the current team details.",
            ReleaseOutcome::Cleared => 'Removed the snapshot file because no snapshot belongs to the current edition.',
        };
    }
}
