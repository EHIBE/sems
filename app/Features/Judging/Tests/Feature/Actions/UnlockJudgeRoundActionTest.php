<?php

declare(strict_types=1);

use App\Features\Judging\Actions\UnlockJudgeRoundAction;
use App\Features\Judging\DTOs\UnlockRoundData;
use App\Features\Judging\Events\JudgeUnlocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Features\Judging\Tests\Support\Transitions;
use App\Features\Submissions\Enums\VersionState;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('unlocks a locked judge with a reason, opens the next revision with a copy of the scores and audits it', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $tabulator = JudgingWorld::tabulator();
    JudgingWorld::freezeClock('2026-12-14 09:30:00');
    Event::fake([JudgeUnlocked::class]);

    $nextRevision = resolve(UnlockJudgeRoundAction::class)->execute($tabulator, new UnlockRoundData($seat->assignmentId, $scene->roundId(), '  The judge mixed up two entries.  '));

    expect($nextRevision)->toBe(2);

    $lock = JudgeRoundLock::query()->sole();

    expect($lock->revision)->toBe(1);
    expect($lock->locked_at->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect($lock->unlocked_at?->toIso8601String())->toBe('2026-12-14T09:30:00+00:00');
    expect($lock->unlocked_by)->toBe($tabulator->id);
    expect($lock->unlock_reason)->toBe('The judge mixed up two entries.');
    expect(JudgeScore::query()->where('revision', 1)->count())->toBe(9);
    expect(JudgeScore::query()->where('revision', 2)->count())->toBe(9);
    expect(JudgeScore::query()->where('revision', 2)->orderBy('id')->first()?->valueThousandths())->toBe(9000);

    $rows = AuditRows::all('judge.unlocked');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($tabulator->id);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect($rows[0]['reason'])->toBe('The judge mixed up two entries.');
    expect(CanonicalJson::of($rows[0]['before']))->toBe(CanonicalJson::of(['round_id' => $scene->roundId(), 'revision' => 1, 'locked' => true]));
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['round_id' => $scene->roundId(), 'revision' => 1, 'locked' => false, 'next_revision' => 2, 'scores_copied' => 9]));

    Event::assertDispatched(
        JudgeUnlocked::class,
        static fn (JudgeUnlocked $event): bool => $event->editionId === $scene->editionId
            && $event->eventId === $scene->eventId
            && $event->roundId === $scene->roundId()
            && $event->judgeAssignmentId === $seat->assignmentId
            && $event->unlockedByUserId === $tabulator->id
            && $event->reason === 'The judge mixed up two entries.',
    );
});

it('refuses a reason that is too short or too long and changes nothing', function (string $reason): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    $exception = Thrown::by(fn () => resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), $reason)), InvalidJudgingActionException::class);

    expect(array_keys(Problems::errors($exception)))->toBe(['reason']);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
    expect(JudgeScore::query()->where('revision', 2)->count())->toBe(0);
    expect(AuditRows::count('judge.unlocked'))->toBe(0);
})->with([
    'empty' => '',
    'nine characters' => 'too short',
    'blanks around a short one' => '      short   ',
    'a thousand and one characters' => str_repeat('r', 1001),
]);

it('lets only COA unlock a judge', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $actor = JudgingWorld::user($role);

    $exception = Thrown::by(fn () => resolve(UnlockJudgeRoundAction::class)->execute($actor, new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'Trying to unlock a judge.')), ForbiddenException::class);

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses a judge that has not locked the round and a judge that was unlocked already', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $action = resolve(UnlockJudgeRoundAction::class);
    $input = new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge asked for another go.');

    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), $input), InvalidJudgingActionException::class)->problemType())->toBe(ProblemType::ValidationFailed);

    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $action->execute(JudgingWorld::tabulator(), $input);

    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), $input), InvalidJudgingActionException::class)->problemType())->toBe(ProblemType::ValidationFailed);
    expect(AuditRows::count('judge.unlocked'))->toBe(1);
    expect(JudgeScore::query()->where('revision', 2)->count())->toBe(9);
});

it('refuses to unlock a round whose tabulated result is already approved or reopened', function (VersionState $state): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Transitions::moveTo($scene, $state);
    $seat = $scene->seat();

    $exception = Thrown::by(
        fn () => resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge wants to change a score.')),
        InvalidJudgingActionException::class,
    );

    expect(Problems::errors($exception))->toBe(['round' => ['The tabulated result of this round is already approved. Reopen or correct that result instead of unlocking the judge.']]);
    expect(JudgeRoundLock::query()->where('judge_assignment_id', $seat->assignmentId)->sole()->unlocked_at)->toBeNull();
})->with([
    'approved' => VersionState::Approved,
    'locked' => VersionState::Locked,
    'reopened' => VersionState::Reopened,
]);

it('unlocks a round whose tabulated result was rejected or is still waiting', function (VersionState $state): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    Transitions::moveTo($scene, $state);
    $seat = $scene->seat();

    resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge wants to change a score.'));

    expect(JudgeRoundLock::query()->where('judge_assignment_id', $seat->assignmentId)->sole()->unlocked_at)->not->toBeNull();
})->with([
    'rejected' => VersionState::Rejected,
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
]);

it('refuses a removed judge, an unknown assignment, an unknown round and a round that is not judged', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $informational = RoundFactory::new()->forEvent($scene->eventId)->inSequence(9)->informational()->createOne()->id;
    $action = resolve(UnlockJudgeRoundAction::class);
    $reason = 'The judge wants to change a score.';

    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new UnlockRoundData(987654, $scene->roundId(), $reason)), NotFoundException::class)->problemType())->toBe(ProblemType::NotFound);
    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, 987654, $reason)), NotFoundException::class)->problemType())->toBe(ProblemType::NotFound);
    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $informational, $reason)), InvalidJudgingActionException::class)->problemType())->toBe(ProblemType::ValidationFailed);

    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    expect(Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), $reason)), InvalidJudgingActionException::class)->problemType())->toBe(ProblemType::ValidationFailed);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('refuses a round of another event', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    Thrown::by(
        fn () => resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $other->roundId(), 'The judge wants to change a score.')),
        NotFoundException::class,
    );

    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('keeps a lock row from changing except for the one time unlock columns', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $lock = JudgeRoundLock::query()->sole();

    expect(function () use ($lock): void {
        $lock->locked_at = $lock->locked_at->addHour();
        $lock->save();
    })->toThrow(ImmutableRecordException::class);
    expect(function () use ($lock): void {
        $lock->revision = 3;
        $lock->save();
    })->toThrow(ImmutableRecordException::class);
    expect(fn () => $lock->delete())->toThrow(ImmutableRecordException::class);

    resolve(UnlockJudgeRoundAction::class)->execute(JudgingWorld::tabulator(), new UnlockRoundData($seat->assignmentId, $scene->roundId(), 'The judge wants to change a score.'));

    $unlocked = JudgeRoundLock::query()->sole();

    expect(function () use ($unlocked): void {
        $unlocked->unlock_reason = 'A different reason entirely.';
        $unlocked->save();
    })->toThrow(ImmutableRecordException::class);
    expect($unlocked->fresh()?->unlock_reason)->toBe('The judge wants to change a score.');
});
