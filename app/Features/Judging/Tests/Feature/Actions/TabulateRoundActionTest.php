<?php

declare(strict_types=1);

use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\Actions\TabulateRoundAction;
use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Events\RoundTabulated;
use App\Features\Judging\Events\TabulationBlocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\TabulationBlockedException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Transitions;
use App\Features\Scoring\Models\Round;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @return array<int, array{rank: int|null, raw: int|null}>
 */
function judgingTabulatedRanking(ResultVersionData $version): array
{
    $ranking = [];

    foreach ($version->entries as $entry) {
        $ranking[$entry->eventEntryId] = ['rank' => $entry->rank, 'raw' => $entry->rawScoreThousandths];
    }

    ksort($ranking);

    return $ranking;
}

it('submits the final ranking of the only judged round when the last active judge locks', function (): void {
    $scene = JudgingWorld::scene();
    Event::fake([RoundTabulated::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    $versions = JudgingFlow::versions($scene);

    expect($versions)->toHaveCount(1);

    $version = $versions[0];

    expect($version->roundId)->toBeNull();
    expect($version->state)->toBe(VersionState::Submitted);
    expect($version->versionNumber)->toBe(1);
    expect($version->createdBy)->toBeNull();
    expect($version->photosExpected)->toBe(0);
    expect($version->remarks)->toBe('Tabulated from 3 judges by the average method.');
    expect(judgingTabulatedRanking($version))->toBe([
        $scene->entryIds[0] => ['rank' => 1, 'raw' => 90000],
        $scene->entryIds[1] => ['rank' => 2, 'raw' => 80000],
        $scene->entryIds[2] => ['rank' => 3, 'raw' => 70000],
    ]);

    $tabulation = Tabulation::query()->sole();

    expect($tabulation->round_id)->toBe($scene->roundId());
    expect($tabulation->method)->toBe(JudgeMethod::Average);
    expect($tabulation->result_version_id)->toBe($version->id);
    expect($tabulation->inputs_hash)->toMatch('/^[0-9a-f]{64}$/');
    expect($tabulation->output['judge_count'])->toBe(3);
    expect($tabulation->output['denominator'])->toBe(3 * 10000 * 100);

    /** @var list<array<string, mixed>> $entries */
    $entries = $tabulation->output['entries'];

    expect(CanonicalJson::of($entries[0]))->toBe(CanonicalJson::of([
        'entry_id' => $scene->entryIds[0],
        'numerator' => 10000 * 3 * 9000,
        'total_thousandths' => 90000,
        'rank' => 1,
        'tied' => false,
    ]));

    Event::assertDispatched(
        RoundTabulated::class,
        static fn (RoundTabulated $event): bool => $event->editionId === $scene->editionId
            && $event->eventId === $scene->eventId
            && $event->roundId === $scene->roundId()
            && $event->tabulationId === $tabulation->id
            && $event->resultVersionId === $version->id
            && $event->isFinalRanking,
    );

    $submitted = AuditRows::all('result.submitted');

    expect($submitted)->toHaveCount(1);
    expect($submitted[0]['actor_type'])->toBe('system');
});

it('tabulates by the rank sum method when the setup picks it', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::RankSum);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [7000, 9000, 8000]);

    $version = JudgingFlow::versions($scene)[0];

    expect($version->remarks)->toBe('Tabulated from 3 judges by the rank sum method.');
    expect(judgingTabulatedRanking($version))->toBe([
        $scene->entryIds[0] => ['rank' => 3, 'raw' => 70000],
        $scene->entryIds[1] => ['rank' => 1, 'raw' => 90000],
        $scene->entryIds[2] => ['rank' => 2, 'raw' => 80000],
    ]);

    $tabulation = Tabulation::query()->sole();

    expect($tabulation->method)->toBe(JudgeMethod::RankSum);

    /** @var list<array<string, mixed>> $entries */
    $entries = $tabulation->output['entries'];

    expect(array_column($entries, 'rank_sum', 'entry_id'))->toBe([
        $scene->entryIds[1] => 3,
        $scene->entryIds[2] => 6,
        $scene->entryIds[0] => 9,
    ]);
});

it('averages the judges per criterion with exact arithmetic', function (): void {
    $scene = JudgingWorld::scene(judges: 2, entries: 2, weightsHundredths: [5000, 5000]);
    $entryOne = $scene->entryIds[0];
    $entryTwo = $scene->entryIds[1];
    [$stage, $technique] = $scene->criterionIds;

    JudgingFlow::save($scene->seat(0), $scene->roundId(), [
        new ScoreInputData($entryOne, $stage, 9000),
        new ScoreInputData($entryOne, $technique, 8500),
        new ScoreInputData($entryTwo, $stage, 8500),
        new ScoreInputData($entryTwo, $technique, 9000),
    ]);
    JudgingFlow::lock($scene->seat(0), $scene->roundId());
    JudgingFlow::save($scene->seat(1), $scene->roundId(), [
        new ScoreInputData($entryOne, $stage, 8500),
        new ScoreInputData($entryOne, $technique, 8000),
        new ScoreInputData($entryTwo, $stage, 9500),
        new ScoreInputData($entryTwo, $technique, 8000),
    ]);
    JudgingFlow::lock($scene->seat(1), $scene->roundId());

    $version = JudgingFlow::versions($scene)[0];

    expect(judgingTabulatedRanking($version))->toBe([
        $entryOne => ['rank' => 2, 'raw' => 85000],
        $entryTwo => ['rank' => 1, 'raw' => 87500],
    ]);
});

it('submits the same raw scores and ranks out of the weight as on a 0 to 10 scale', function (JudgeMethod $method): void {
    $tenScale = [[8500, 8000, 8000], [9000, 7000, 6000], [7500, 9000, 9500]];
    $rankings = [];

    foreach ([false, true] as $outOfWeight) {
        $scene = JudgingWorld::scene(method: $method, handlePrefix: $outOfWeight ? 'OOW' : 'HYS', outOfWeight: $outOfWeight);

        foreach ($scene->seats as $judge => $seat) {
            $scores = [];

            foreach ($scene->entryIds as $position => $entryId) {
                foreach ($scene->criterionIds as $index => $criterionId) {
                    $value = $tenScale[$position][$index] - 500 * $judge;
                    $scores[] = new ScoreInputData($entryId, $criterionId, $outOfWeight ? intdiv($value * [3000, 4000, 3000][$index], 1000) : $value);
                }
            }

            JudgingFlow::save($seat, $scene->roundId(), $scores);
            JudgingFlow::lock($seat, $scene->roundId());
        }

        $rankings[] = array_values(judgingTabulatedRanking(JudgingFlow::versions($scene)[0]));
    }

    expect($rankings[1])->toBe($rankings[0]);
    expect(array_column($rankings[0], 'raw'))->toBe([76500, 68000, 82000]);
})->with([
    'average' => [JudgeMethod::Average],
    'rank sum' => [JudgeMethod::RankSum],
]);

it('passes a tie on as shared ranks and never breaks it by row order', function (): void {
    $scene = JudgingWorld::scene(entries: 4);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [8000, 9000, 8000, 7000]);

    expect(judgingTabulatedRanking(JudgingFlow::versions($scene)[0]))->toBe([
        $scene->entryIds[0] => ['rank' => 2, 'raw' => 80000],
        $scene->entryIds[1] => ['rank' => 1, 'raw' => 90000],
        $scene->entryIds[2] => ['rank' => 2, 'raw' => 80000],
        $scene->entryIds[3] => ['rank' => 4, 'raw' => 70000],
    ]);

    /** @var list<array<string, mixed>> $entries */
    $entries = Tabulation::query()->sole()->output['entries'];

    expect($entries[1]['tied'])->toBeTrue();
});

it('does nothing when the same inputs were tabulated already', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    $again = resolve(TabulateRoundAction::class)->execute(ActorData::system(), $scene->roundId());

    expect($again->isUnchanged)->toBeTrue();
    expect($again->resultVersionId)->toBe(JudgingFlow::versions($scene)[0]->id);
    expect(Tabulation::query()->count())->toBe(1);
    expect(JudgingFlow::versions($scene))->toHaveCount(1);
});

it('refuses to tabulate while a judge has not locked', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);

    $exception = Thrown::by(
        fn () => resolve(TabulateRoundAction::class)->execute(ActorData::system(), $scene->roundId()),
        InvalidJudgingActionException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Tabulation::query()->count())->toBe(0);
});

it('keeps the lock and announces a blocked tabulation while the method is not set', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset);
    Event::fake([TabulationBlocked::class, RoundTabulated::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    expect(JudgeRoundLock::query()->count())->toBe(3);
    expect(Tabulation::query()->count())->toBe(0);
    expect(JudgingFlow::versions($scene))->toBe([]);

    Event::assertDispatched(
        TabulationBlocked::class,
        static fn (TabulationBlocked $event): bool => $event->editionId === $scene->editionId
            && $event->eventId === $scene->eventId
            && $event->roundId === $scene->roundId()
            && $event->reason === TabulationBlockedException::METHOD_UNSET,
    );
    Event::assertNotDispatched(RoundTabulated::class);
});

it('tabulates by the trimmed mean method with three judges', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::TrimmedMean);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    $version = JudgingFlow::versions($scene)[0];

    expect($version->remarks)->toBe('Tabulated from 3 judges by the trimmed mean method.');
    expect(judgingTabulatedRanking($version)[$scene->entryIds[0]])->toBe(['rank' => 1, 'raw' => 90000]);
});

it('refuses the trimmed mean under three judges with a plain message', function (): void {
    $scene = JudgingWorld::scene(judges: 2, method: JudgeMethod::TrimmedMean);
    Event::fake([TabulationBlocked::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(0);

    Event::assertDispatched(
        TabulationBlocked::class,
        static fn (TabulationBlocked $event): bool => $event->reason === TabulationBlockedException::RESULT_REFUSED,
    );
});

it('throws the blocked tabulation to a direct caller after announcing it', function (): void {
    $scene = JudgingWorld::scene(method: JudgeMethod::Unset);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Event::fake([TabulationBlocked::class]);

    $exception = Thrown::by(
        fn () => resolve(TabulateRoundAction::class)->execute(ActorData::system(), $scene->roundId()),
        TabulationBlockedException::class,
    );

    expect($exception->reason)->toBe(TabulationBlockedException::METHOD_UNSET);

    Event::assertDispatched(TabulationBlocked::class);
});

it('blocks a tabulation when the scale is missing', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);
    DB::table('judging_setups')->where('id', $scene->setupId)->update(['scale_min' => null, 'scale_max' => null, 'scale_step' => null]);
    JudgingWorld::fillScores($scene, $scene->seat(2), $scene->roundId());
    JudgingWorld::lockDirect($scene->seat(2), $scene->roundId());
    Event::fake([TabulationBlocked::class]);

    $exception = Thrown::by(
        fn () => resolve(TabulateRoundAction::class)->execute(ActorData::system(), $scene->roundId()),
        TabulationBlockedException::class,
    );

    expect($exception->reason)->toBe(TabulationBlockedException::SETUP_INCOMPLETE);
});

it('keeps the lock and announces the refusal when the result cannot be submitted', function (): void {
    $scene = JudgingWorld::scene(locked: true);
    Event::fake([TabulationBlocked::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);

    expect(JudgeRoundLock::query()->count())->toBe(3);
    expect(Tabulation::query()->count())->toBe(0);
    expect(JudgingFlow::versions($scene))->toBe([]);

    Event::assertDispatched(
        TabulationBlocked::class,
        static fn (TabulationBlocked $event): bool => $event->reason === TabulationBlockedException::RESULT_REFUSED,
    );
});

it('keeps the tabulation out of reach of anyone but the system', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $actor = JudgingWorld::user($role);

    $exception = Thrown::by(fn () => resolve(TabulateRoundAction::class)->execute($actor, $scene->roundId()), ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(AuditRows::count('auth.denied'))->toBe(1);
    expect(Tabulation::query()->count())->toBe(0);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('supersedes the submitted version when the unlocked judge locks again with other scores', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($scene->seat(0)->assignmentId, $scene->roundId(), 'The judge mixed up two entries.'));

    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [7000, 8000, 9000], 2);

    $versions = JudgingFlow::versions($scene);

    expect($versions)->toHaveCount(2);
    expect($versions[0]->versionNumber)->toBe(2);
    expect($versions[0]->state)->toBe(VersionState::Submitted);
    expect($versions[1]->versionNumber)->toBe(1);
    expect($versions[1]->state)->toBe(VersionState::Superseded);
    expect(Tabulation::query()->count())->toBe(2);
    expect(judgingTabulatedRanking($versions[0]))->toEqual([
        $scene->entryIds[0] => ['rank' => 1, 'raw' => 83333],
        $scene->entryIds[1] => ['rank' => 2, 'raw' => 80000],
        $scene->entryIds[2] => ['rank' => 3, 'raw' => 76667],
    ]);
});

it('supersedes a version that is under review when the round is tabulated again', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Transitions::moveTo($scene, VersionState::UnderReview);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($scene->seat(1)->assignmentId, $scene->roundId(), 'The judge asked to fix one score.'));

    JudgingFlow::lock($scene->seat(1), $scene->roundId());

    $versions = JudgingFlow::versions($scene);

    expect($versions)->toHaveCount(2);
    expect($versions[0]->state)->toBe(VersionState::Submitted);
    expect($versions[1]->state)->toBe(VersionState::Superseded);
});

it('treats the lock of the same scores at a new revision as new inputs', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($scene->seat(2)->assignmentId, $scene->roundId(), 'The judge wants to double check.'));

    JudgingFlow::lock($scene->seat(2), $scene->roundId());

    expect(Tabulation::query()->count())->toBe(2);
    expect(JudgingFlow::versions($scene))->toHaveCount(2);
});

it('submits a round version when the event has several judged rounds and no rule picks the last one', function (): void {
    $scene = JudgingWorld::scene(rounds: 2);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(0), [9000, 8000, 7000]);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [7000, 8000, 9000]);

    $first = JudgingFlow::versions($scene, $scene->roundId(0));
    $second = JudgingFlow::versions($scene, $scene->roundId(1));

    expect($first)->toHaveCount(1);
    expect($first[0]->roundId)->toBe($scene->roundId(0));
    expect($second)->toHaveCount(1);
    expect($second[0]->roundId)->toBe($scene->roundId(1));
    expect(JudgingFlow::versions($scene))->toBe([]);
});

it('submits the final ranking from the last judged round under the last round only rule', function (): void {
    $scene = JudgingWorld::scene(rounds: 2, roundRule: RoundRule::LastRoundOnly);
    Event::fake([RoundTabulated::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(0), [9000, 8000, 7000]);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [7000, 8000, 9000]);

    $final = JudgingFlow::versions($scene);

    expect($final)->toHaveCount(1);
    expect($final[0]->roundId)->toBeNull();
    expect(judgingTabulatedRanking($final[0])[$scene->entryIds[2]]['rank'])->toBe(1);
    expect(JudgingFlow::versions($scene, $scene->roundId(0)))->toHaveCount(1);

    Event::assertDispatched(RoundTabulated::class, static fn (RoundTabulated $event): bool => $event->roundId === $scene->roundId(1) && $event->isFinalRanking);
    Event::assertDispatched(RoundTabulated::class, static fn (RoundTabulated $event): bool => $event->roundId === $scene->roundId(0) && ! $event->isFinalRanking);
});

it('sums the judged round totals into the final ranking under the sum of round scores rule', function (): void {
    $scene = JudgingWorld::scene(rounds: 2, roundRule: RoundRule::SumOfRoundScores);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(0), [9000, 8000, 7000]);

    expect(JudgingFlow::versions($scene))->toBe([]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [6000, 7500, 9000]);

    $final = JudgingFlow::versions($scene);

    expect($final)->toHaveCount(1);
    expect($final[0]->roundId)->toBeNull();
    expect($final[0]->remarks)->toBe('Combined from 2 judged rounds by the sum of round scores rule.');
    expect(judgingTabulatedRanking($final[0]))->toBe([
        $scene->entryIds[0] => ['rank' => 3, 'raw' => 150000],
        $scene->entryIds[1] => ['rank' => 2, 'raw' => 155000],
        $scene->entryIds[2] => ['rank' => 1, 'raw' => 160000],
    ]);
});

it('weights the judged round totals into the final ranking under the weighted rounds rule', function (): void {
    $scene = JudgingWorld::scene(rounds: 2, roundRule: RoundRule::WeightedRounds);
    Round::query()->whereKey($scene->roundId(0))->update(['weight' => 30]);
    Round::query()->whereKey($scene->roundId(1))->update(['weight' => 70]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(0), [9000, 8000, 7000]);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [6000, 8000, 9000]);

    $final = JudgingFlow::versions($scene)[0];

    expect($final->roundId)->toBeNull();
    expect(judgingTabulatedRanking($final))->toBe([
        $scene->entryIds[0] => ['rank' => 3, 'raw' => 69000],
        $scene->entryIds[1] => ['rank' => 2, 'raw' => 80000],
        $scene->entryIds[2] => ['rank' => 1, 'raw' => 84000],
    ]);
});

it('refuses the final ranking while the round weights do not total 100', function (): void {
    $scene = JudgingWorld::scene(rounds: 2, roundRule: RoundRule::WeightedRounds);
    Round::query()->whereKey($scene->roundId(0))->update(['weight' => 30]);
    Round::query()->whereKey($scene->roundId(1))->update(['weight' => 60]);
    Event::fake([TabulationBlocked::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(0), [9000, 8000, 7000]);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [6000, 8000, 9000]);

    expect(JudgingFlow::versions($scene))->toBe([]);

    Event::assertDispatched(
        TabulationBlocked::class,
        static fn (TabulationBlocked $event): bool => $event->reason === TabulationBlockedException::RESULT_REFUSED,
    );

    $exception = Thrown::by(
        fn () => resolve(TabulateRoundAction::class)->execute(ActorData::system(), $scene->roundId(1)),
        TabulationBlockedException::class,
    );

    expect($exception->problemDetail())->toContain('total 90 percent');
});

it('waits for the earlier judged rounds before it combines the final ranking', function (): void {
    $scene = JudgingWorld::scene(rounds: 2, roundRule: RoundRule::SumOfRoundScores);
    Event::fake([TabulationBlocked::class]);

    JudgingFlow::everyoneLocks($scene, $scene->roundId(1), [6000, 8000, 9000]);

    Event::assertDispatched(
        TabulationBlocked::class,
        static fn (TabulationBlocked $event): bool => $event->reason === TabulationBlockedException::ROUNDS_PENDING,
    );
    expect(JudgingFlow::versions($scene))->toBe([]);
});

it('uses the revision each judge last locked and nothing from other revisions', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge mixed up the order.'));
    JudgingFlow::save($seat, $scene->roundId(), $scene->scoresPerEntry([5000, 5000, 5000]), 2);

    expect(Tabulation::query()->count())->toBe(1);

    JudgingFlow::lock($seat, $scene->roundId());

    $latest = JudgingFlow::versions($scene)[0];

    expect(judgingTabulatedRanking($latest))->toBe([
        $scene->entryIds[0] => ['rank' => 1, 'raw' => 50000],
        $scene->entryIds[1] => ['rank' => 1, 'raw' => 50000],
        $scene->entryIds[2] => ['rank' => 1, 'raw' => 50000],
    ]);
});
