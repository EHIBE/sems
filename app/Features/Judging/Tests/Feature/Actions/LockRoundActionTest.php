<?php

declare(strict_types=1);

use App\Features\Judging\Actions\LockRoundAction;
use App\Features\Judging\DTOs\JudgeLockData;
use App\Features\Judging\DTOs\LockRoundData;
use App\Features\Judging\Events\JudgeRoundLocked;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\InvalidScoresException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\Tabulation;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\Event;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('locks a complete round for the judge, audits it and announces the progress', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000));
    Event::fake([JudgeRoundLocked::class]);

    $locked = JudgingFlow::lock($seat, $scene->roundId());

    expect($locked->revision)->toBe(1);
    expect($locked->lockedAt->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');

    $lock = JudgeRoundLock::query()->sole();

    expect($lock->judge_assignment_id)->toBe($seat->assignmentId);
    expect($lock->round_id)->toBe($scene->roundId());
    expect($lock->revision)->toBe(1);
    expect($lock->unlocked_at)->toBeNull();

    $rows = AuditRows::all('judge.locked');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('judge');
    expect($rows[0]['actor_id'])->toBe($seat->judgeId);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['round_id' => $scene->roundId(), 'revision' => 1]));

    Event::assertDispatched(
        JudgeRoundLocked::class,
        static fn (JudgeRoundLocked $event): bool => $event->editionId === $scene->editionId
            && $event->eventId === $scene->eventId
            && $event->roundId === $scene->roundId()
            && $event->judgeAssignmentId === $seat->assignmentId
            && $event->revision === 1
            && $event->lockedCount === 1
            && $event->activeJudgeCount === 3,
    );
});

it('counts the judges that have locked in the announcement', function (): void {
    $scene = JudgingWorld::scene();
    Event::fake([JudgeRoundLocked::class]);

    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [8000, 8000, 8000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [8000, 8000, 8000]);

    Event::assertDispatched(JudgeRoundLocked::class, static fn (JudgeRoundLocked $event): bool => $event->lockedCount === 2 && $event->activeJudgeCount === 3);
});

it('refuses to lock a round that is not completely scored and writes nothing', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::save($seat, $scene->roundId(), array_slice($scene->scores(8000), 0, 7));

    $exception = Thrown::by(fn (): JudgeLockData => JudgingFlow::lock($seat, $scene->roundId()), InvalidScoresException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Problems::errors($exception))->toBe(['scores' => ['2 scores are still missing.']]);
    expect(JudgeRoundLock::query()->count())->toBe(0);
    expect(AuditRows::count('judge.locked'))->toBe(0);
});

it('refuses to lock a round the judge has not scored at all', function (): void {
    $scene = JudgingWorld::scene();

    $exception = Thrown::by(fn (): JudgeLockData => JudgingFlow::lock($scene->seat(), $scene->roundId()), InvalidScoresException::class);

    expect(Problems::errors($exception))->toBe(['scores' => ['9 scores are still missing.']]);
});

it('returns the existing lock when the judge locks again and writes nothing new', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000));
    $first = JudgingFlow::lock($seat, $scene->roundId());
    JudgingWorld::freezeClock('2026-12-14 07:00:00');

    $second = JudgingFlow::lock($seat, $scene->roundId());

    expect($second->revision)->toBe($first->revision);
    expect($second->lockedAt->toIso8601String())->toBe($first->lockedAt->toIso8601String());
    expect(JudgeRoundLock::query()->count())->toBe(1);
    expect(AuditRows::count('judge.locked'))->toBe(1);
});

it('does not tabulate until the last active judge has locked', function (): void {
    $scene = JudgingWorld::scene();

    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);
    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(0);
    expect(JudgingFlow::versions($scene))->toBe([]);
});

it('leaves the judges that were removed out of the count that completes a round', function (): void {
    $scene = JudgingWorld::scene();
    JudgeAssignment::query()->whereKey($scene->seat(2)->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(0);

    JudgingFlow::scoreAndLock($scene, $scene->seat(1), $scene->roundId(), [9000, 8000, 7000]);

    expect(Tabulation::query()->count())->toBe(1);
});

it('refuses a removed judge', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat(2);
    JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000));
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    $exception = Thrown::by(fn (): JudgeLockData => JudgingFlow::lock($seat, $scene->roundId()), NotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
    expect(JudgeRoundLock::query()->count())->toBe(0);
});

it('refuses a round outside the event of the token with a not found and audits the attempt', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $seat = $scene->seat();

    $exception = Thrown::by(
        fn () => resolve(LockRoundAction::class)->execute($seat->actor(), new LockRoundData($seat->context(), $other->roundId())),
        NotFoundException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::NotFound);

    $rows = AuditRows::all('auth.denied');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('judge');
    expect($rows[0]['subject_type'])->toBe('round');
    expect($rows[0]['subject_id'])->toBe($other->roundId());
    expect($rows[0]['reason'])->toBe('judging.round_out_of_scope');
});

it('refuses an unknown round with a not found', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();

    Thrown::by(
        fn () => resolve(LockRoundAction::class)->execute($seat->actor(), new LockRoundData($seat->context(), 987654)),
        NotFoundException::class,
    );

    expect(JudgeRoundLock::query()->count())->toBe(0);
});

it('refuses a round that is not a judged round', function (): void {
    $scene = JudgingWorld::scene();
    $informational = RoundFactory::new()->forEvent($scene->eventId)->inSequence(9)->informational()->createOne()->id;
    $seat = $scene->seat();

    $exception = Thrown::by(
        fn () => resolve(LockRoundAction::class)->execute($seat->actor(), new LockRoundData($seat->context(), $informational)),
        NotFoundException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::NotFound);
});

it('refuses to lock while the scale and the criteria are not set', function (): void {
    $scene = JudgingWorld::scene(configured: false);
    $seat = $scene->seat();

    $exception = Thrown::by(fn (): JudgeLockData => JudgingFlow::lock($seat, $scene->roundId()), InvalidJudgingActionException::class);

    expect($exception->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Problems::errors($exception))->toBe(['round' => ['Judging is not set up for this round yet.']]);
});

it('keeps a lock out of reach of anyone but a judge', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::save($seat, $scene->roundId(), $scene->scores(8000));
    $tabulator = JudgingWorld::user(Role::Tabulator);

    $exception = Thrown::by(
        fn () => resolve(LockRoundAction::class)->execute($tabulator, new LockRoundData($seat->context(), $scene->roundId())),
        ForbiddenException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(JudgeRoundLock::query()->count())->toBe(0);
    expect(AuditRows::count('auth.denied'))->toBe(1);
});
