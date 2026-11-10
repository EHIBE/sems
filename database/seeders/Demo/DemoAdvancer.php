<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Models\User;
use App\Features\Editions\Models\Edition;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Models\Queries\ResultVersionReader;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Verification\Models\Claim;
use App\Shared\Authorization\ActorData;
use Illuminate\Database\ConnectionInterface;

final readonly class DemoAdvancer
{
    public const string NOTHING_LEFT = 'The demo has nothing left to advance.';

    public function __construct(
        private DemoWorldLoader $loader,
        private DemoResultSteps $steps,
        private ResultVersionReader $versions,
        private ConnectionInterface $database,
    ) {}

    public function advance(Edition $edition): string
    {
        return $this->database->transaction(fn (): string => $this->step($this->loader->load($edition)));
    }

    private function step(DemoWorld $world): string
    {
        return $this->approveUnderReview($world)
            ?? $this->openSubmitted($world)
            ?? $this->continueJudging($world)
            ?? $this->startNextEvent($world)
            ?? self::NOTHING_LEFT;
    }

    private function approveUnderReview(DemoWorld $world): ?string
    {
        [$record, $version] = $this->oldest($world, VersionState::UnderReview);

        if (! $record instanceof DemoEventRecord || ! $version instanceof ResultVersionData) {
            return null;
        }

        $tabulator = $this->claimant($version->id) ?? $world->cast->tabulator($record->spec->index);
        $this->steps->approve($tabulator, $version);

        return $tabulator->name.' approved '.$this->label($record, $version).'.';
    }

    private function openSubmitted(DemoWorld $world): ?string
    {
        [$record, $version] = $this->oldest($world, VersionState::Submitted);

        if (! $record instanceof DemoEventRecord || ! $version instanceof ResultVersionData) {
            return null;
        }

        $tabulator = $world->cast->tabulator($record->spec->index);
        $this->steps->open($tabulator, $version);

        return $tabulator->name.' opened '.$this->label($record, $version).' for review.';
    }

    private function continueJudging(DemoWorld $world): ?string
    {
        foreach ($this->waitingEvents($world) as $record) {
            $locked = $this->lockedJudgeIds($record);

            if ($record->judges === [] || $locked === []) {
                continue;
            }

            return $this->lockNextJudge($record, $locked);
        }

        return null;
    }

    private function startNextEvent(DemoWorld $world): ?string
    {
        foreach ($this->waitingEvents($world) as $record) {
            if ($record->spec->isJudged) {
                return $this->lockNextJudge($record, $this->lockedJudgeIds($record));
            }

            $this->steps->submit($record, null, $record->spec->ranks);

            return $record->volunteer->name.' submitted the final ranking of '.$record->spec->name.'.';
        }

        return null;
    }

    /**
     * @param  list<int>  $locked
     */
    private function lockNextJudge(DemoEventRecord $record, array $locked): ?string
    {
        foreach ($record->judges as $judge) {
            if (in_array($judge->judgeId, $locked, true)) {
                continue;
            }

            $this->steps->score($record, $judge, $record->spec->ranks);
            $this->steps->lockScores($record, $judge);

            return 'Judge '.$judge->handle.' scored and locked '.$record->spec->name.'.';
        }

        return null;
    }

    /**
     * @return list<DemoEventRecord> Scored events with no final ranking yet, in the order of their last session
     */
    private function waitingEvents(DemoWorld $world): array
    {
        $waiting = array_values(array_filter(
            $world->events,
            fn (DemoEventRecord $record): bool => $record->spec->isScored && ! $this->hasFinalRanking($record),
        ));

        usort($waiting, static fn (DemoEventRecord $left, DemoEventRecord $right): int => [$left->spec->lastSession()->day, $left->spec->lastSession()->startsAt, $left->spec->index]
            <=> [$right->spec->lastSession()->day, $right->spec->lastSession()->startsAt, $right->spec->index]);

        return $waiting;
    }

    private function hasFinalRanking(DemoEventRecord $record): bool
    {
        return ResultVersion::query()->where('event_id', $record->eventId)->whereNull('round_id')->exists();
    }

    /**
     * @return list<int>
     */
    private function lockedJudgeIds(DemoEventRecord $record): array
    {
        if ($record->judgedRoundId === null) {
            return [];
        }

        $assignmentIds = JudgeRoundLock::query()
            ->where('round_id', $record->judgedRoundId)
            ->whereNull('unlocked_at')
            ->get(['judge_assignment_id'])
            ->map(static fn (JudgeRoundLock $lock): int => $lock->judge_assignment_id)
            ->all();

        return array_values(JudgeAssignment::query()
            ->whereIn('id', $assignmentIds)
            ->get(['judge_id'])
            ->map(static fn (JudgeAssignment $assignment): int => $assignment->judge_id)
            ->all());
    }

    /**
     * @return array{DemoEventRecord|null, ResultVersionData|null}
     */
    private function oldest(DemoWorld $world, VersionState $state): array
    {
        $byEvent = [];

        foreach ($world->events as $record) {
            $byEvent[$record->eventId] = $record;
        }

        $version = ResultVersion::query()
            ->whereIn('event_id', array_keys($byEvent))
            ->where('state', $state)
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->first(['id', 'event_id']);

        if (! $version instanceof ResultVersion) {
            return [null, null];
        }

        return [$byEvent[$version->event_id] ?? null, $this->versions->get($version->id)];
    }

    private function claimant(int $versionId): ?ActorData
    {
        $userId = Claim::query()->where('result_version_id', $versionId)->value('claimed_by');
        $user = is_int($userId) ? User::query()->find($userId) : null;

        return $user instanceof User ? $user->toActorData() : null;
    }

    private function label(DemoEventRecord $record, ResultVersionData $version): string
    {
        $scope = $version->roundId === null ? 'the final ranking' : 'a round result';

        return $scope.' of '.$record->spec->name.' (version '.$version->versionNumber.')';
    }
}
