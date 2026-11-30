<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Accounts\Models\User;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Models\Event;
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
            ?? $this->playNext($world)
            ?? $this->lockNextEvent($world)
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
            foreach ($record->spec->rounds as $round) {
                $locked = $round->isJudged ? $this->lockedJudgeIds($record, $round) : [];

                if ($locked !== [] && count($locked) < count($record->judges)) {
                    return $this->lockNextJudge($record, $round, $locked);
                }
            }
        }

        return null;
    }

    private function playNext(DemoWorld $world): ?string
    {
        $next = null;

        foreach ($this->waitingEvents($world) as $record) {
            $round = $this->nextRound($record);

            if (! $round instanceof DemoRoundSpec && ($record->spec->isJudged() || $record->spec->isGenerated())) {
                continue;
            }

            $session = $round instanceof DemoRoundSpec ? $round->session : $record->spec->lastSession();
            $key = [$session->day, $session->startsAt, $record->spec->index];

            if ($next === null || $key < $next[0]) {
                $next = [$key, $record, $round];
            }
        }

        if ($next === null) {
            return null;
        }

        [, $record, $round] = $next;

        if ($round instanceof DemoRoundSpec && $round->isJudged) {
            return $this->lockNextJudge($record, $round, []);
        }

        if ($round instanceof DemoRoundSpec) {
            $this->steps->submitRound($record, $round);

            return $record->volunteerFor($record->roundId($round->name))->name.' submitted the '.$round->name.' result of '.$record->spec->name.'.';
        }

        $this->steps->submit($record, null, $record->spec->ranks);

        return $record->volunteer->name.' submitted the final ranking of '.$record->spec->name.'.';
    }

    private function lockNextEvent(DemoWorld $world): ?string
    {
        $byEvent = [];

        foreach ($world->events as $record) {
            $byEvent[$record->eventId] = $record;
        }

        $officialIds = Event::query()->whereIn('id', array_keys($byEvent))->whereNotNull('official_version_id')->pluck('official_version_id');
        $eventIds = ResultVersion::query()->whereIn('id', $officialIds)->where('state', VersionState::Approved)->orderBy('event_id')->pluck('event_id');
        $record = null;

        foreach ($eventIds as $eventId) {
            $candidate = is_int($eventId) ? $byEvent[$eventId] ?? null : null;

            if ($candidate instanceof DemoEventRecord && ! $this->hasUnlockedSegment($candidate)) {
                $record = $candidate;

                break;
            }
        }

        if (! $record instanceof DemoEventRecord) {
            return null;
        }

        $tabulator = $world->cast->tabulator($record->spec->index);
        $this->steps->lockEvent($tabulator, $record);

        return $tabulator->name.' locked '.$record->spec->name.'.';
    }

    private function hasUnlockedSegment(DemoEventRecord $record): bool
    {
        return $record->spec->isPageant && Event::query()->where('parent_event_id', $record->eventId)->whereNull('locked_at')->exists();
    }

    /**
     * @param  list<int>  $locked
     */
    private function lockNextJudge(DemoEventRecord $record, DemoRoundSpec $round, array $locked): ?string
    {
        foreach ($record->judges as $seat => $judge) {
            if (in_array($judge->judgeId, $locked, true)) {
                continue;
            }

            $this->steps->score($record, $round, $judge, $seat);
            $this->steps->lockScores($record, $round, $judge);

            return 'Judge '.$judge->handle.' scored and locked the '.$round->name.' of '.$record->spec->name.'.';
        }

        return null;
    }

    private function nextRound(DemoEventRecord $record): ?DemoRoundSpec
    {
        foreach ($record->spec->rounds as $round) {
            $isPlayed = $round->isJudged
                ? $this->lockedJudgeIds($record, $round) !== []
                : ResultVersion::query()->where('round_id', $record->roundId($round->name))->exists();

            if (! $isPlayed) {
                return $round;
            }
        }

        return null;
    }

    /**
     * @return list<DemoEventRecord> Scored events with no final ranking yet
     */
    private function waitingEvents(DemoWorld $world): array
    {
        return array_values(array_filter(
            $world->events,
            fn (DemoEventRecord $record): bool => $record->spec->isScored && ! $record->spec->isPageant && ! $this->hasFinalRanking($record),
        ));
    }

    private function hasFinalRanking(DemoEventRecord $record): bool
    {
        return ResultVersion::query()->where('event_id', $record->eventId)->whereNull('round_id')->exists();
    }

    /**
     * @return list<int>
     */
    private function lockedJudgeIds(DemoEventRecord $record, DemoRoundSpec $round): array
    {
        $assignmentIds = JudgeRoundLock::query()
            ->where('round_id', $record->roundId($round->name))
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
        $round = $version->roundId === null ? false : array_search($version->roundId, $record->roundIds, true);
        $scope = is_string($round) ? 'the '.$round.' result' : 'the final ranking';

        return $scope.' of '.$record->spec->name.' (version '.$version->versionNumber.')';
    }
}
