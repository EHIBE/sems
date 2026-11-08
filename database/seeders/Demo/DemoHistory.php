<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Directory\Models\Department;
use App\Features\Standings\Actions\RecordTieDecisionAction;
use App\Features\Standings\DTOs\TieDecisionData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Shared\Authorization\ActorData;
use App\Shared\Support\ScenarioClock;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use RuntimeException;

final readonly class DemoHistory
{
    public const string REJECT_REASON = 'Demo: the ranks of first and second place were swapped on the sheet.';

    public const string CORRECT_REASON = 'Demo: COA corrected first and second place from the referee form.';

    public const string REOPEN_REASON = 'Demo: the organiser filed a written protest about first and second place.';

    public const string DISCARD_REASON = 'Demo: the protest was reviewed and the original ranking stands.';

    public const string WAIVE_REASON = 'Demo: the score sheet photo was lost, the paper copy is with COA.';

    public const string NOTE = 'Demo: the referee form arrived late but complete.';

    public const string FORFEIT_REASON = 'Demo: the team did not reach the venue before the start time.';

    public const string TIE_REASON = 'Demo: the COA chair drew lots in front of both delegations.';

    private const int RESULT_LAG_MINUTES = 15;

    private const int DEFAULT_SESSION_MINUTES = 120;

    private const string RELEASE_RUN_TIME = '23:30';

    private const string REOPEN_TIME = '09:00';

    public function __construct(
        private DemoResultSteps $steps,
        private RecordTieDecisionAction $recordTieDecision,
        private Kernel $artisan,
    ) {}

    public function play(DemoWorld $world, ScenarioClock $clock, CarbonImmutable $now): void
    {
        foreach (range(0, DemoScenario::TODAY_DAY - 1) as $day) {
            $this->run($clock, $this->pastTasks($world, $day));
            $clock->moveTo($world->calendar->at($day, self::RELEASE_RUN_TIME));
            $this->release();
        }

        $this->run($clock, $this->todayTasks($world, $now));
        $clock->moveTo($now);
        $this->release();
    }

    /**
     * @param  list<array{CarbonImmutable, Closure(Closure(int): void): void}>  $tasks
     */
    private function run(ScenarioClock $clock, array $tasks): void
    {
        usort($tasks, static fn (array $left, array $right): int => $left[0] <=> $right[0]);

        foreach ($tasks as [$base, $task]) {
            $task(static function (int $minutes) use ($clock, $base): void {
                $clock->moveTo($base->addMinutes($minutes));
            });
        }
    }

    private function release(): void
    {
        $this->artisan->call('sems:release-due');
    }

    /**
     * @return list<array{CarbonImmutable, Closure(Closure(int): void): void}>
     */
    private function pastTasks(DemoWorld $world, int $day): array
    {
        $tasks = [];

        foreach ($world->events as $record) {
            foreach ($record->spec->rounds as $round) {
                if ($round->day === $day && $round->ranks !== null) {
                    $tasks[] = [$this->roundTime($world, $record, $round), $this->roundTask($world, $record, $round)];
                }
            }

            if ($record->spec->outcome->isHistory() && $record->spec->outcome !== DemoOutcome::RoundsApproved && $record->spec->finalDay() === $day) {
                $tasks[] = [$this->resultTime($world, $record), $this->eventTask($world, $record)];
            }

            if ($record->spec->outcome === DemoOutcome::ReopenApproved && $record->spec->finalDay() + 1 === $day) {
                $tasks[] = [$world->calendar->at($day, self::REOPEN_TIME), $this->reopenApprovedTask($world, $record)];
            }
        }

        return $tasks;
    }

    /**
     * @return Closure(Closure(int): void): void
     */
    private function eventTask(DemoWorld $world, DemoEventRecord $record): Closure
    {
        $tabulator = $world->cast->tabulator($record->spec->index);
        $ranks = $record->spec->ranks;

        return match ($record->spec->outcome) {
            DemoOutcome::Released => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $this->released($at, $tabulator, $record, $ranks);
            },
            DemoOutcome::ReleasedLocked => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $this->released($at, $tabulator, $record, $ranks);
                $at(30);
                $this->steps->lockEvent($tabulator, $record);
            },
            DemoOutcome::TieDecided => function (Closure $at) use ($world, $tabulator, $record, $ranks): void {
                $this->released($at, $tabulator, $record, $ranks);
                $at(30);
                $this->decideTie($world, $tabulator, $ranks);
            },
            DemoOutcome::ForfeitConfirmed => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $forfeit = $record->spec->forfeit ?? throw new RuntimeException('The demo event '.$record->spec->name.' names no forfeit.');
                $at(-60);
                $reportId = $this->steps->reportForfeit($record, $forfeit, self::FORFEIT_REASON);
                $at(0);
                $version = $this->steps->submit($record, null, $ranks, $forfeit);
                $at(10);
                $version = $this->steps->open($tabulator, $version);
                $at(15);
                $this->steps->confirmForfeit($tabulator, $reportId);
                $at(20);
                $this->steps->approve($tabulator, $version);
            },
            DemoOutcome::RejectedResubmitted => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $at(0);
                $version = $this->steps->submit($record, null, $this->swapped($ranks));
                $at(10);
                $version = $this->steps->open($tabulator, $version);
                $at(15);
                $this->steps->reject($tabulator, $version, self::REJECT_REASON);
                $this->released($at, $tabulator, $record, $ranks, 35);
            },
            DemoOutcome::Corrected => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $at(0);
                $version = $this->steps->submit($record, null, $this->swapped($ranks));
                $at(10);
                $version = $this->steps->open($tabulator, $version);
                $at(20);
                $this->steps->correct($tabulator, $version, $record->entries($ranks), self::CORRECT_REASON);
            },
            DemoOutcome::ReopenApproved => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $this->released($at, $tabulator, $record, $this->swapped($ranks));
            },
            DemoOutcome::ReopenDiscarded => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $approved = $this->released($at, $tabulator, $record, $ranks);
                $at(90);
                $reopened = $this->steps->reopen($tabulator, $approved, $record->entries($this->swapped($ranks)), self::REOPEN_REASON);
                $at(100);
                $this->steps->discard($tabulator, $reopened, self::DISCARD_REASON);
            },
            DemoOutcome::EditedBeforeReview => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $at(0);
                $version = $this->steps->submit($record, null, $this->swapped($ranks));
                $at(5);
                $version = $this->steps->edit($record, $version, $ranks);
                $at(20);
                $version = $this->steps->open($tabulator, $version);
                $at(30);
                $this->steps->approve($tabulator, $version);
            },
            DemoOutcome::PhotosWaived => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $at(0);
                $version = $this->steps->submit($record, null, $ranks, null, 1);
                $at(10);
                $version = $this->steps->open($tabulator, $version);
                $at(15);
                $version = $this->steps->waivePhotos($tabulator, $version, self::WAIVE_REASON);
                $at(20);
                $this->steps->approve($tabulator, $version);
            },
            DemoOutcome::Noted => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $at(0);
                $version = $this->steps->submit($record, null, $ranks);
                $at(10);
                $version = $this->steps->open($tabulator, $version);
                $at(12);
                $this->steps->note($tabulator, $version, self::NOTE);
                $at(20);
                $this->steps->approve($tabulator, $version);
            },
            DemoOutcome::JudgedReleased => fn (Closure $at) => $this->judged($at, $tabulator, $record, $ranks),
            DemoOutcome::JudgedLocked => function (Closure $at) use ($tabulator, $record, $ranks): void {
                $this->judged($at, $tabulator, $record, $ranks);
                $at(30);
                $this->steps->lockEvent($tabulator, $record);
            },
            default => throw new RuntimeException('The outcome '.$record->spec->outcome->value.' is not a history outcome.'),
        };
    }

    /**
     * @return Closure(Closure(int): void): void
     */
    private function reopenApprovedTask(DemoWorld $world, DemoEventRecord $record): Closure
    {
        $tabulator = $world->cast->tabulator($record->spec->index);

        return function (Closure $at) use ($tabulator, $record): void {
            $at(0);
            $reopened = $this->steps->reopen($tabulator, $this->steps->latest($record), $record->entries($record->spec->ranks), self::REOPEN_REASON);
            $at(10);
            $this->steps->approve($tabulator, $reopened);
        };
    }

    /**
     * @return Closure(Closure(int): void): void
     */
    private function roundTask(DemoWorld $world, DemoEventRecord $record, DemoRoundSpec $round): Closure
    {
        $tabulator = $world->cast->tabulator($record->spec->index);
        $ranks = $round->ranks ?? [];

        return function (Closure $at) use ($tabulator, $record, $round, $ranks): void {
            $at(0);
            $version = $this->steps->submit($record, $record->roundId($round->name), $ranks);
            $at(10);
            $version = $this->steps->open($tabulator, $version);
            $at(20);
            $this->steps->approve($tabulator, $version);
        };
    }

    /**
     * @return list<array{CarbonImmutable, Closure(Closure(int): void): void}>
     */
    private function todayTasks(DemoWorld $world, CarbonImmutable $now): array
    {
        $tasks = [];
        $awaiting = 0;
        $submitted = 0;

        foreach ($world->events as $record) {
            $tabulator = $world->cast->tabulator($record->spec->index);
            $ranks = $record->spec->ranks;

            $task = match ($record->spec->outcome) {
                DemoOutcome::ReleasedToday => function (Closure $at) use ($tabulator, $record, $ranks): void {
                    $this->approvedAt($at, $tabulator, $record, $ranks, [0, 10, 30]);
                },
                DemoOutcome::AwaitingRelease => function (Closure $at) use ($tabulator, $record, $ranks): void {
                    $this->approvedAt($at, $tabulator, $record, $ranks, [0, 15, 30]);
                },
                DemoOutcome::UnderReview => function (Closure $at) use ($tabulator, $record, $ranks): void {
                    $at(0);
                    $version = $this->steps->submit($record, null, $ranks);
                    $at(12);
                    $this->steps->open($tabulator, $version);
                },
                DemoOutcome::Submitted => function (Closure $at) use ($record, $ranks): void {
                    $at(0);
                    $this->steps->submit($record, null, $ranks);
                },
                DemoOutcome::JudgingInProgress => fn (Closure $at) => $this->judgingInProgress($at, $record, $ranks),
                default => null,
            };

            if ($task === null) {
                continue;
            }

            $minutesAgo = match ($record->spec->outcome) {
                DemoOutcome::ReleasedToday => 180,
                DemoOutcome::AwaitingRelease => [70, 40][$awaiting++ % 2],
                DemoOutcome::UnderReview => 15,
                DemoOutcome::Submitted => [12, 5][$submitted++ % 2],
                default => 30,
            };

            $tasks[] = [$now->subMinutes($minutesAgo), $task];
        }

        return $tasks;
    }

    /**
     * @param  Closure(int): void  $at
     * @param  array<string, int>  $ranks
     */
    private function released(Closure $at, ActorData $tabulator, DemoEventRecord $record, array $ranks, int $start = 0): ResultVersionData
    {
        return $this->approvedAt($at, $tabulator, $record, $ranks, [$start, $start + 10, $start + 20]);
    }

    /**
     * @param  Closure(int): void  $at
     * @param  array<string, int>  $ranks
     * @param  array{int, int, int}  $minutes
     */
    private function approvedAt(Closure $at, ActorData $tabulator, DemoEventRecord $record, array $ranks, array $minutes): ResultVersionData
    {
        $at($minutes[0]);
        $version = $this->steps->submit($record, null, $ranks);
        $at($minutes[1]);
        $version = $this->steps->open($tabulator, $version);
        $at($minutes[2]);

        return $this->steps->approve($tabulator, $version);
    }

    /**
     * @param  Closure(int): void  $at
     * @param  array<string, int>  $ranks
     */
    private function judged(Closure $at, ActorData $tabulator, DemoEventRecord $record, array $ranks): void
    {
        foreach ($record->judges as $seat => $judge) {
            $at(-30 + $seat * 5);
            $this->steps->score($record, $judge, $ranks);
            $at(-28 + $seat * 5);
            $this->steps->lockScores($record, $judge);
        }

        $at(10);
        $version = $this->steps->open($tabulator, $this->steps->latest($record));
        $at(20);
        $this->steps->approve($tabulator, $version);
    }

    /**
     * @param  Closure(int): void  $at
     * @param  array<string, int>  $ranks
     */
    private function judgingInProgress(Closure $at, DemoEventRecord $record, array $ranks): void
    {
        $lastSeat = count($record->judges) - 1;

        foreach ($record->judges as $seat => $judge) {
            $at($seat * 8);

            if ($seat === $lastSeat) {
                $this->steps->score($record, $judge, $ranks, 2);

                continue;
            }

            $this->steps->score($record, $judge, $ranks);
            $at($seat * 8 + 2);
            $this->steps->lockScores($record, $judge);
        }
    }

    /**
     * @param  array<string, int>  $ranks
     */
    private function decideTie(DemoWorld $world, ActorData $tabulator, array $ranks): void
    {
        $tiedCodes = array_keys(array_filter($ranks, static fn (int $rank): bool => count(array_keys($ranks, $rank, true)) > 1));
        $departmentIds = array_values(Department::query()
            ->whereIn('code', $tiedCodes)
            ->orderBy('id')
            ->get(['id'])
            ->map(static fn (Department $department): int => $department->id)
            ->all());

        $this->recordTieDecision->execute($tabulator, new TieDecisionData(
            $world->editionId,
            $departmentIds,
            array_reverse($departmentIds),
            self::TIE_REASON,
        ));
    }

    private function resultTime(DemoWorld $world, DemoEventRecord $record): CarbonImmutable
    {
        $last = $record->spec->lastSession();

        return $this->endOf($world, $last)->addMinutes(self::RESULT_LAG_MINUTES);
    }

    private function roundTime(DemoWorld $world, DemoEventRecord $record, DemoRoundSpec $round): CarbonImmutable
    {
        foreach ($record->spec->sessions as $session) {
            if ($session->day === $round->day && $session->label === $round->name) {
                return $this->endOf($world, $session)->addMinutes(self::RESULT_LAG_MINUTES);
            }
        }

        throw new RuntimeException('The demo round '.$round->name.' has no session.');
    }

    private function endOf(DemoWorld $world, DemoSessionSpec $session): CarbonImmutable
    {
        return $session->endsAt === null
            ? $world->calendar->at($session->day, $session->startsAt)->addMinutes(self::DEFAULT_SESSION_MINUTES)
            : $world->calendar->at($session->day, $session->endsAt);
    }

    /**
     * @param  array<string, int>  $ranks
     * @return array<string, int>
     */
    private function swapped(array $ranks): array
    {
        $first = array_search(1, $ranks, true);
        $second = array_search(2, $ranks, true);

        if (! is_string($first) || ! is_string($second)) {
            return $ranks;
        }

        $ranks[$first] = 2;
        $ranks[$second] = 1;
        asort($ranks);

        return $ranks;
    }
}
