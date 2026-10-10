<?php

declare(strict_types=1);

use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use Database\Factories\CriterionFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\JudgeRoundLockFactory;
use Database\Factories\JudgeScoreFactory;
use Database\Factories\JudgeTallyPhotoFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\TabulationFactory;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

it('allows one judge per handle', function (): void {
    JudgeFactory::new()->withHandle('HYS-J03')->createOne();

    expect(fn (): mixed => JudgeFactory::new()->withHandle('HYS-J03')->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('allows one judging setup per event', function (): void {
    $scene = JudgingWorld::scene();

    expect(fn (): mixed => JudgingSetupFactory::new()->forEvent($scene->eventId)->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('allows one criterion per sequence of a setup', function (): void {
    $scene = JudgingWorld::scene();

    expect(fn (): mixed => CriterionFactory::new()->forSetup($scene->setupId)->inSequence(1)->createOne())->toThrow(UniqueConstraintViolationException::class);
    expect(CriterionFactory::new()->forSetup($scene->setupId)->inSequence(9)->createOne())->toBeInstanceOf(Criterion::class);
});

it('allows one assignment per judge and setup', function (): void {
    $scene = JudgingWorld::scene(judges: 1);

    expect(fn (): mixed => JudgeAssignmentFactory::new()->forSetup($scene->setupId)->forJudge($scene->seat()->judgeId)->createOne())->toThrow(UniqueConstraintViolationException::class);
});

it('allows one score per judge, round, entry, criterion and revision', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $make = fn (int $revision): JudgeScore => JudgeScoreFactory::new()
        ->forAssignment($seat->assignmentId)
        ->forRound($scene->roundId())
        ->forEntry($scene->entryIds[0])
        ->forCriterion($scene->criterionIds[0])
        ->atRevision($revision)
        ->createOne();

    $make(1);

    expect(fn (): mixed => $make(1))->toThrow(UniqueConstraintViolationException::class);
    expect($make(2))->toBeInstanceOf(JudgeScore::class);
});

it('allows one lock per judge, round and revision', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    JudgeRoundLockFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->atRevision(1)->createOne();

    expect(fn (): mixed => JudgeRoundLockFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->atRevision(1)->createOne())->toThrow(UniqueConstraintViolationException::class);
    expect(JudgeRoundLockFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->atRevision(2)->createOne())->toBeInstanceOf(JudgeRoundLock::class);
});

it('refuses a score for a judge, round, entry or criterion that does not exist', function (string $column): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $row = [
        'judge_assignment_id' => $seat->assignmentId,
        'round_id' => $scene->roundId(),
        'event_entry_id' => $scene->entryIds[0],
        'criterion_id' => $scene->criterionIds[0],
        'revision' => 1,
        'value' => '8.000',
        'created_at' => '2026-12-14 06:00:00',
        'updated_at' => '2026-12-14 06:00:00',
        $column => 987654,
    ];

    expect(fn (): mixed => DB::table('judge_scores')->insert($row))->toThrow(QueryException::class);
})->with(['judge_assignment_id', 'round_id', 'event_entry_id', 'criterion_id']);

it('keeps the attributes only the actions set out of mass assignment', function (string $model, string $column): void {
    expect(fn (): mixed => new $model([$column => 'x']))->toThrow(MassAssignmentException::class);
})->with([
    'judge lockout counter' => [Judge::class, 'failed_attempts'],
    'judge lockout time' => [Judge::class, 'locked_until'],
    'unlock reason' => [JudgeRoundLock::class, 'unlock_reason'],
    'unlock author' => [JudgeRoundLock::class, 'unlocked_by'],
    'answered by' => [UnlockRequest::class, 'answered_by'],
    'answer reason' => [UnlockRequest::class, 'answer_reason'],
    'setup id on a judge' => [Judge::class, 'id'],
]);

it('keeps the pin hash out of the serialised assignment', function (): void {
    $scene = JudgingWorld::scene(judges: 1);

    $array = JudgeAssignment::query()->findOrFail($scene->seat()->assignmentId)->toArray();

    expect($array)->not->toHaveKey('pin_hash');
});

it('refuses to change or delete the insert-only tables', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $tabulation = TabulationFactory::new()->forRound($scene->roundId())->createOne();
    $photo = JudgeTallyPhotoFactory::new()->forAssignment($scene->seat()->assignmentId)->forRound($scene->roundId())->createOne();

    foreach ([$tabulation, $photo] as $record) {
        expect(fn () => $record->delete())->toThrow(ImmutableRecordException::class);
    }

    expect(function () use ($tabulation): void {
        $tabulation->inputs_hash = str_repeat('a', 64);
        $tabulation->save();
    })->toThrow(ImmutableRecordException::class);
    expect(Tabulation::query()->count())->toBe(1);
    expect(JudgeTallyPhoto::query()->count())->toBe(1);
});
