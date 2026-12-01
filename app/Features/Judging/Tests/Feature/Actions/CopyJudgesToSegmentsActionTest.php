<?php

declare(strict_types=1);

use App\Features\Judging\Actions\CopyJudgesToSegmentsAction;
use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\CopyJudgesData;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\IssuedPinData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidJudgingSetupException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Authorization\Role;
use Database\Factories\EventFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

/**
 * @return list<int>
 */
function seatedJudgeIds(): array
{
    return array_values(Judge::query()->orderBy('handle')->get()->map(static fn (Judge $judge): int => $judge->id)->all());
}

/**
 * @return array{0: int, 1: int, 2: int}
 */
function pageantWithJudgedSegments(): array
{
    $first = JudgingWorld::scene(judges: 2, eventName: 'Hiyas, Talent');
    $second = JudgingWorld::scene(judges: 0, eventName: 'Hiyas, Final Q and A');
    $pageantId = EventFactory::new()->forEdition($first->editionId)->pageant()->createOne(['name' => 'Hiyas'])->id;
    DB::table('events')->where('id', $first->eventId)->update(['parent_event_id' => $pageantId, 'segment_weight' => '40.00']);
    DB::table('events')->where('id', $second->eventId)->update(['parent_event_id' => $pageantId, 'segment_weight' => '60.00']);

    return [$pageantId, $first->eventId, $second->eventId];
}

it('assigns the chosen judges to every chosen segment and skips seats that are taken', function (): void {
    [$pageantId, $talent, $final] = pageantWithJudgedSegments();
    $judgeIds = seatedJudgeIds();

    $issued = resolve(CopyJudgesToSegmentsAction::class)->execute(JudgingWorld::organizer(), new CopyJudgesData($pageantId, $judgeIds, [$talent, $final]));

    expect(array_map(static fn (IssuedPinData $pin): array => [$pin->eventId, $pin->handle], $issued))->toBe([[$final, 'HYS-J01'], [$final, 'HYS-J02']])
        ->and(array_map(static fn (IssuedPinData $pin): bool => preg_match('/^\d{6}$/', $pin->pin) === 1, $issued))->toBe([true, true])
        ->and(JudgeAssignment::query()->whereNull('removed_at')->count())->toBe(4)
        ->and(DB::table('audit_log')->where('action', 'judge.assigned')->count())->toBe(2);
});

it('issues nothing new when the same copy is sent again', function (): void {
    [$pageantId, $talent, $final] = pageantWithJudgedSegments();
    $input = new CopyJudgesData($pageantId, seatedJudgeIds(), [$talent, $final]);
    $action = resolve(CopyJudgesToSegmentsAction::class);

    $action->execute(JudgingWorld::organizer(), $input);

    expect($action->execute(JudgingWorld::organizer(), $input))->toBe([])
        ->and(JudgeAssignment::query()->count())->toBe(4);
});

it('refuses an event that is not a segment of the pageant, an unknown judge and a plain event', function (CopyJudgesData $input): void {
    expect(fn (): array => resolve(CopyJudgesToSegmentsAction::class)->execute(JudgingWorld::organizer(), $input))
        ->toThrow(InvalidJudgingActionException::class);

    expect(JudgeAssignment::query()->count())->toBe(2);
})->with([
    'foreign event' => fn (): CopyJudgesData => new CopyJudgesData(pageantWithJudgedSegments()[0], [1], [JudgingWorld::scene(judges: 0, handlePrefix: 'OTH')->eventId]),
    'unknown judge' => function (): CopyJudgesData {
        [$pageantId, , $final] = pageantWithJudgedSegments();

        return new CopyJudgesData($pageantId, [999999], [$final]);
    },
    'no segments' => fn (): CopyJudgesData => new CopyJudgesData(pageantWithJudgedSegments()[0], [1], []),
    'plain event' => function (): CopyJudgesData {
        [, $talent, $final] = pageantWithJudgedSegments();

        return new CopyJudgesData($talent, [1], [$final]);
    },
]);

it('refuses roles that do not manage judging and audits the attempt', function (Role $role): void {
    [$pageantId, , $final] = pageantWithJudgedSegments();

    expect(fn (): array => resolve(CopyJudgesToSegmentsAction::class)->execute(JudgingWorld::user($role), new CopyJudgesData($pageantId, seatedJudgeIds(), [$final])))
        ->toThrow(ForbiddenException::class);

    expect(DB::table('audit_log')->where('action', 'auth.denied')->count())->toBe(1);
})->with([
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses the rank sum method on a segment', function (): void {
    [, $talent] = pageantWithJudgedSegments();

    $exception = Thrown::by(fn () => resolve(SaveJudgingSetupAction::class)->execute(JudgingWorld::organizer(), new SaveJudgingSetupData(
        $talent,
        JudgeMethod::RankSum,
        new ScaleData(0, 10000, 500),
        [new CriterionInputData(null, 'Overall', 10000)],
    )), InvalidJudgingSetupException::class);

    expect($exception->problemExtensions())->toBe(['errors' => ['method' => ['A segment uses the average method, because its average score counts toward the pageant.']]]);
});

it('refuses a segment that is not judged and seats no one', function (): void {
    [$pageantId, $talent, $final] = pageantWithJudgedSegments();
    DB::table('events')->where('id', $final)->update(['is_judged' => false]);

    $exception = Thrown::by(
        fn (): array => resolve(CopyJudgesToSegmentsAction::class)->execute(JudgingWorld::organizer(), new CopyJudgesData($pageantId, seatedJudgeIds(), [$talent, $final])),
        InvalidJudgingActionException::class,
    );

    expect($exception->problemExtensions())->toBe(['errors' => ['segment_ids' => ['Choose judged segments only. COA enters the score of a segment that is not judged.']]]);

    expect(JudgeAssignment::query()->whereNull('removed_at')->count())->toBe(2);
});
