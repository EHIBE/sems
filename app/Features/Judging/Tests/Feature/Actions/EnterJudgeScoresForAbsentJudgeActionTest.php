<?php

declare(strict_types=1);

use App\Features\Judging\Actions\EnterJudgeScoresForAbsentJudgeAction;
use App\Features\Judging\DTOs\EnterScoresData;
use App\Features\Judging\DTOs\ScoreInputData;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Models\JudgeTallyPhoto;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Features\Judging\Tests\Support\Scene;
use App\Features\Judging\Tests\Support\Seat;
use App\Features\Judging\Tests\Support\TallyPhotos;
use App\Features\Judging\Tests\Support\Transitions;
use App\Features\Submissions\Enums\VersionState;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use App\Shared\Media\UnsupportedPhotoException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
    Storage::fake('local');
});

/**
 * @param  list<ScoreInputData>|null  $scores
 */
function judgingTally(Scene $scene, Seat $seat, ?array $scores = null, string $reason = 'The judge lost the tablet; the paper tally is attached.', ?string $photo = null): EnterScoresData
{
    return new EnterScoresData($seat->assignmentId, $scene->roundId(), $scores ?? $scene->scoresPerEntry([9000, 8000, 7000]), $reason, $photo ?? TallyPhotos::jpeg());
}

it('enters the scores of an absent judge from the paper tally and locks them', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    $tabulator = JudgingWorld::tabulator();
    Event::fake([JudgeRoundLocked::class]);

    $revision = resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute($tabulator, judgingTally($scene, $seat));

    expect($revision)->toBe(1);
    expect(JudgeScore::query()->where('judge_assignment_id', $seat->assignmentId)->where('revision', 1)->count())->toBe(9);

    $lock = JudgeRoundLock::query()->sole();

    expect($lock->judge_assignment_id)->toBe($seat->assignmentId);
    expect($lock->revision)->toBe(1);
    expect($lock->locked_at->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');

    $photo = JudgeTallyPhoto::query()->sole();

    expect($photo->judge_assignment_id)->toBe($seat->assignmentId);
    expect($photo->round_id)->toBe($scene->roundId());
    expect($photo->revision)->toBe(1);
    expect($photo->entered_by)->toBe($tabulator->id);
    expect($photo->disk)->toBe('local');
    expect($photo->mime)->toBe('image/jpeg');
    expect($photo->sha256)->toMatch('/^[0-9a-f]{64}$/');
    expect($photo->path)->toStartWith("judging/tally/{$scene->eventId}/{$scene->roundId()}/");
    Storage::disk('local')->assertExists($photo->path);

    $rows = AuditRows::all('judge.scores_entered_by_coa');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_id'])->toBe($tabulator->id);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['reason'])->toBe('The judge lost the tablet; the paper tally is attached.');
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['round_id' => $scene->roundId(), 'revision' => 1, 'scores' => 9, 'photo_sha256' => $photo->sha256]));

    Event::assertDispatched(
        JudgeRoundLocked::class,
        static fn (JudgeRoundLocked $event): bool => $event->judgeAssignmentId === $seat->assignmentId && $event->revision === 1 && $event->lockedCount === 1 && $event->activeJudgeCount === 3,
    );
});

it('tabulates the round when the paper tally completes it', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);

    resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $scene->seat(2)));

    expect(Tabulation::query()->count())->toBe(1);
    expect(JudgingFlow::versions($scene))->toHaveCount(1);
});

it('corrects a judge who already locked by writing the next revision', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    $revisionOne = DB::table('judge_scores')->where('judge_assignment_id', $seat->assignmentId)->where('revision', 1)->orderBy('id')->pluck('value')->all();
    $tabulator = JudgingWorld::tabulator();

    resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute($tabulator, judgingTally($scene, $seat, $scene->scoresPerEntry([5000, 5000, 5000]), 'The paper tally shows other scores.'));

    $locks = JudgeRoundLock::query()->where('judge_assignment_id', $seat->assignmentId)->orderBy('revision')->get();

    $first = $locks->sole(static fn (JudgeRoundLock $lock): bool => $lock->revision === 1);
    $second = $locks->sole(static fn (JudgeRoundLock $lock): bool => $lock->revision === 2);

    expect($locks)->toHaveCount(2);
    expect($first->unlocked_at)->not->toBeNull();
    expect($first->unlocked_by)->toBe($tabulator->id);
    expect($first->unlock_reason)->toBe('Replaced by a paper tally entered by COA: The paper tally shows other scores.');
    expect($second->revision)->toBe(2);
    expect($second->unlocked_at)->toBeNull();
    expect(DB::table('judge_scores')->where('judge_assignment_id', $seat->assignmentId)->where('revision', 1)->orderBy('id')->pluck('value')->all())->toBe($revisionOne);
    expect(Tabulation::query()->count())->toBe(2);

    $versions = JudgingFlow::versions($scene);

    expect($versions)->toHaveCount(2);
    expect($versions[1]->state)->toBe(VersionState::Superseded);
});

it('refuses a tally that does not cover every entry and criterion before it stores the photo', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);

    $exception = Thrown::by(
        fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat, array_slice($scene->scores(8000), 0, 8))),
        InvalidScoresException::class,
    );

    expect(Problems::errors($exception))->toBe(['scores' => ['One score is still missing.']]);
    expect(JudgeScore::query()->count())->toBe(0);
    expect(JudgeTallyPhoto::query()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('refuses a value outside the scale or off the step', function (): void {
    $scene = JudgingWorld::scene();
    $scores = $scene->scores(8000);
    $scores[0] = new ScoreInputData($scores[0]->eventEntryId, $scores[0]->criterionId, 12000);
    $scores[1] = new ScoreInputData($scores[1]->eventEntryId, $scores[1]->criterionId, 8200);

    $exception = Thrown::by(
        fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $scene->seat(2), $scores)),
        InvalidScoresException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['scores.0.value', 'scores.1.value']);
    expect(JudgeScore::query()->count())->toBe(0);
});

it('refuses a paper tally value above the weight of its criterion when the setup scores out of the weight', function (): void {
    $scene = JudgingWorld::scene(outOfWeight: true);
    $scores = $scene->scores(25000);
    $scores[0] = new ScoreInputData($scores[0]->eventEntryId, $scores[0]->criterionId, 30500);

    $exception = Thrown::by(
        fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $scene->seat(2), $scores)),
        InvalidScoresException::class,
    );

    expect(Problems::errors($exception))->toBe(['scores.0.value' => ['The highest score for Stage presence is 30.']]);
    expect(JudgeScore::query()->count())->toBe(0);
});

it('requires a photo, a real photo and a reason', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    $action = resolve(EnterJudgeScoresForAbsentJudgeAction::class);

    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new EnterScoresData($seat->assignmentId, $scene->roundId(), $scene->scores(8000), 'The paper tally is attached.', '')), InvalidJudgingActionException::class)->problemDetail())->toBe('The scores cannot be entered.');
    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat, null, 'short')), InvalidJudgingActionException::class)->problemDetail())->toBe('The reason is too short.');
    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat, null, 'The paper tally is attached.', TallyPhotos::notAPhoto())), UnsupportedPhotoException::class)->problemType())->toBe(ProblemType::UnsupportedMediaType);
    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat, null, 'The paper tally is attached.', str_repeat('x', PhotoStore::MAX_BYTES + 1))), PhotoTooLargeException::class)->problemType())->toBe(ProblemType::PayloadTooLarge);

    expect(JudgeScore::query()->count())->toBe(0);
    expect(JudgeRoundLock::query()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('removes the stored photo when the tally is refused after the photo was stored', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(0);
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Transitions::moveTo($scene, VersionState::Approved);

    $exception = Thrown::by(
        fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat)),
        InvalidJudgingActionException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Storage::disk('local')->allFiles())->toBe([]);
    expect(JudgeTallyPhoto::query()->count())->toBe(0);
    expect(JudgeRoundLock::query()->where('judge_assignment_id', $seat->assignmentId)->count())->toBe(1);
});

it('refuses a removed judge and removes the stored photo', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    Thrown::by(fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $seat)), InvalidJudgingActionException::class);

    expect(Storage::disk('local')->allFiles())->toBe([]);
    expect(JudgeScore::query()->count())->toBe(0);
});

it('lets only COA enter scores for a judge', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);

    $exception = Thrown::by(fn () => resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::user($role), judgingTally($scene, $seat)), ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(JudgeScore::query()->count())->toBe(0);
    expect(Storage::disk('local')->allFiles())->toBe([]);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('keeps a tally photo from changing or being deleted', function (): void {
    $scene = JudgingWorld::scene();
    resolve(EnterJudgeScoresForAbsentJudgeAction::class)->execute(JudgingWorld::tabulator(), judgingTally($scene, $scene->seat(2)));
    $photo = JudgeTallyPhoto::query()->sole();

    expect(function () use ($photo): void {
        $photo->path = 'elsewhere.jpg';
        $photo->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $photo->delete())->toThrow(ImmutableRecordException::class);
});
