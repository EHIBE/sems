<?php

declare(strict_types=1);

use App\Features\Judging\Actions\SaveJudgeScoresAction;
use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\DTOs\JudgeScoresData;
use App\Features\Judging\DTOs\SaveScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Exceptions\RoundLockedException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Features\Judging\Tests\Support\Scene;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\EventEntryFactory;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

dataset('judging invalid score cases', [
    'a value above the scale maximum' => ['above_maximum', 'scores.0.value', 'The value must be from 0 to 10.'],
    'a negative value' => ['negative', 'scores.0.value', 'The value must be from 0 to 10.'],
    'a value off the step' => ['off_step', 'scores.0.value', 'The value must be a multiple of 0.5 counted from 0.'],
    'an entry of another event' => ['foreign_entry', 'scores.0.event_entry_id', 'This entry is not part of the round.'],
    'an unknown criterion' => ['unknown_criterion', 'scores.0.criterion_id', 'This criterion is not part of the event.'],
    'the same cell twice' => ['duplicate', 'scores.1.criterion_id', 'This entry and criterion appear more than once.'],
    'no scores' => ['empty', 'scores', 'Send at least one score.'],
    'too many scores' => ['too_many', 'scores', 'Send at most 500 scores at a time.'],
]);

/**
 * @return list<ScoreInputData>
 */
function judgingInvalidScores(Scene $scene, string $case): array
{
    $entry = $scene->entryIds[0];
    $criterion = $scene->criterionIds[0];

    return match ($case) {
        'above_maximum' => [new ScoreInputData($entry, $criterion, 10500)],
        'negative' => [new ScoreInputData($entry, $criterion, -500)],
        'off_step' => [new ScoreInputData($entry, $criterion, 8300)],
        'foreign_entry' => [new ScoreInputData(EventEntryFactory::new()->forEvent(JudgingWorld::scene(handlePrefix: 'ZZZ')->eventId)->createOne()->id, $criterion, 8000)],
        'unknown_criterion' => [new ScoreInputData($entry, 987654, 8000)],
        'duplicate' => [new ScoreInputData($entry, $criterion, 8000), new ScoreInputData($entry, $criterion, 9000)],
        'empty' => [],
        'too_many' => array_fill(0, 501, new ScoreInputData($entry, $criterion, 8000)),
        default => throw new LogicException('Unknown case '.$case),
    };
}

/**
 * @return array<int, array{id: int, value: int|null, updated_at: string}>
 */
function judgingStoredScores(int $assignmentId, int $revision): array
{
    $rows = [];

    foreach (JudgeScore::query()->where('judge_assignment_id', $assignmentId)->where('revision', $revision)->orderBy('id')->get() as $score) {
        $rows[$score->id] = ['id' => $score->id, 'value' => FixedPoint::fromStored($score->value, FixedPoint::THOUSANDTHS), 'updated_at' => $score->updated_at?->toIso8601String() ?? ''];
    }

    return $rows;
}

it('saves the draft scores of the first revision and returns the judge own scores', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    $saved = JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8500));

    expect($saved->revision)->toBe(1);
    expect($saved->isLocked)->toBeFalse();
    expect($saved->scores)->toHaveCount(9);
    expect($saved->scores[0]->valueThousandths)->toBe(8500);
    expect(JudgeScore::query()->where('judge_assignment_id', $seat->assignmentId)->count())->toBe(9);
    expect(JudgeScore::query()->where('judge_assignment_id', '<>', $seat->assignmentId)->count())->toBe(0);
});

it('stores the exact decimal value', function (): void {
    $scene = JudgingWorld::scene();

    JudgingFlow::save($scene->seat(), $scene->roundId(), [new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 8500)]);

    expect(FixedPoint::fromStored(JudgeScore::query()->sole()->value, FixedPoint::THOUSANDTHS))->toBe(8500);
});

it('accepts a partial save and keeps the rest empty', function (): void {
    $scene = JudgingWorld::scene();

    $saved = JudgingFlow::save($scene->seat(), $scene->roundId(), [new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 9000)]);

    expect($saved->scores)->toHaveCount(1);
});

it('accepts the lowest and the highest value of the scale', function (): void {
    $scene = JudgingWorld::scene();

    $saved = JudgingFlow::save($scene->seat(), $scene->roundId(), [
        new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 0),
        new ScoreInputData($scene->entryIds[0], $scene->criterionIds[1], 10000),
    ]);

    expect($saved->scores)->toHaveCount(2);
});

it('is idempotent by the natural key and replaces a draft value', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $cell = new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 8000);

    JudgingFlow::save($seat, $scene->roundId(), [$cell]);
    JudgingFlow::save($seat, $scene->roundId(), [$cell]);

    expect(JudgeScore::query()->count())->toBe(1);

    $saved = JudgingFlow::save($seat, $scene->roundId(), [new ScoreInputData($cell->eventEntryId, $cell->criterionId, 9500)]);

    expect(JudgeScore::query()->count())->toBe(1);
    expect($saved->scores[0]->valueThousandths)->toBe(9500);
});

it('refuses invalid scores with a field error and saves nothing', function (string $case, string $field, string $message): void {
    $scene = JudgingWorld::scene();

    $exception = Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($scene->seat(), $scene->roundId(), judgingInvalidScores($scene, $case)), InvalidScoresException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Problems::errors($exception)[$field] ?? [])->toContain($message);
    expect(JudgeScore::query()->count())->toBe(0);
})->with('judging invalid score cases');

it('reports every faulty score of the same request together', function (): void {
    $scene = JudgingWorld::scene();

    $exception = Thrown::by(
        fn (): JudgeScoresData => JudgingFlow::save($scene->seat(), $scene->roundId(), [
            new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 10500),
            new ScoreInputData($scene->entryIds[0], $scene->criterionIds[1], 8000),
            new ScoreInputData($scene->entryIds[1], $scene->criterionIds[0], 8300),
        ]),
        InvalidScoresException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['scores.0.value', 'scores.2.value']);
});

it('refuses a round of another event with a not found and audits it', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $seat = $scene->seat();

    $exception = Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($seat, $other->roundId(), $other->scores(8000)), NotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
    expect(JudgeScore::query()->count())->toBe(0);
    expect(AuditRows::all('auth.denied')[0]['reason'])->toBe('judging.round_out_of_scope');
});

it('refuses a judge that was removed', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000)), NotFoundException::class);

    expect(JudgeScore::query()->count())->toBe(0);
});

it('refuses to score while the scale and the criteria are not set', function (): void {
    $scene = JudgingWorld::scene(configured: false);

    $exception = Thrown::by(
        fn (): JudgeScoresData => JudgingFlow::save($scene->seat(), $scene->roundId(), [new ScoreInputData($scene->entryIds[0], 1, 8000)]),
        InvalidJudgingActionException::class,
    );

    expect(Problems::errors($exception))->toBe(['round' => ['Judging is not set up for this round yet.']]);
});

it('keeps the scores of a locked revision untouched and answers round locked', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $before = judgingStoredScores($seat->assignmentId, 1);

    $exception = Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($seat, $scene->roundId(), $scene->scores(1000)), RoundLockedException::class);

    expect($exception->problemType())->toBe(ProblemType::RoundLocked);
    expect($exception->problemExtensions())->toBe(['revision' => 1]);
    expect(judgingStoredScores($seat->assignmentId, 1))->toBe($before);
    expect(JudgeScore::query()->count())->toBe(9);
});

it('opens the next revision after an unlock without touching the locked rows', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $locked = judgingStoredScores($seat->assignmentId, 1);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge mixed up two entries.'));
    JudgingWorld::freezeClock('2026-12-14 08:00:00');

    $saved = JudgingFlow::save($seat, $scene->roundId(), [new ScoreInputData($scene->entryIds[0], $scene->criterionIds[0], 4000)], 2);

    expect($saved->revision)->toBe(2);
    expect($saved->scores)->toHaveCount(9);
    expect(judgingStoredScores($seat->assignmentId, 1))->toBe($locked);
    expect(array_column(judgingStoredScores($seat->assignmentId, 2), 'value'))->toContain(4000);
    expect(JudgeScore::query()->where('revision', 1)->count())->toBe(9);
    expect(JudgeScore::query()->where('revision', 2)->count())->toBe(9);
});

it('answers round locked to a device that still sends the revision that was locked', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $tabulator = JudgingWorld::user(Role::Tabulator);
    resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge mixed up two entries.'));

    $exception = Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($seat, $scene->roundId(), $scene->scores(1000), 1), RoundLockedException::class);

    expect($exception->problemExtensions())->toBe(['revision' => 1]);
});

it('refuses a revision that is ahead of the server', function (): void {
    $scene = JudgingWorld::scene();

    $exception = Thrown::by(fn (): JudgeScoresData => JudgingFlow::save($scene->seat(), $scene->roundId(), $scene->scores(8000), 2), InvalidScoresException::class);

    expect(Problems::errors($exception))->toBe(['revision' => ['The revision is ahead of the server.']]);
});

it('keeps the model from changing or deleting a score of a locked revision', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $score = JudgeScore::query()->firstOrFail();

    expect(function () use ($score): void {
        $score->value = '1.000';
        $score->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $score->delete())->toThrow(ImmutableRecordException::class);
    expect(judgingStoredScores($seat->assignmentId, 1)[$score->id]['value'])->toBe(9000);
});

it('lets the model change a draft score', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000));
    $score = JudgeScore::query()->firstOrFail();

    $score->value = '7.500';
    $score->save();

    expect(judgingStoredScores($seat->assignmentId, 1)[$score->id]['value'])->toBe(7500);
});

it('keeps scoring out of reach of anyone but a judge', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $actor = JudgingWorld::user($role);

    $exception = Thrown::by(
        fn () => resolve(SaveJudgeScoresAction::class)->execute($actor, new SaveScoresData($seat->context(), $scene->roundId(), 1, $scene->scores(8000))),
        ForbiddenException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(JudgeScore::query()->count())->toBe(0);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);
