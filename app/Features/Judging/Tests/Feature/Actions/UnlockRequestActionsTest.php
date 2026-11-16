<?php

declare(strict_types=1);

use App\Features\Judging\Actions\AnswerUnlockRequestAction;
use App\Features\Judging\Actions\RequestUnlockAction;
use App\Features\Judging\DTOs\AnswerUnlockData;
use App\Features\Judging\DTOs\RequestUnlockData;
use App\Features\Judging\Enums\UnlockRequestStatus;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgeRoundLock;
use App\Features\Judging\Models\UnlockRequest;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\FailingAuditRecorder;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use App\Shared\Core\Exceptions\ImmutableRecordException;
use App\Shared\Core\Problems\ProblemType;
use Database\Factories\UnlockRequestFactory;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('files a request for a judge who locked the round', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $organizer = JudgingWorld::organizer();

    $id = resolve(RequestUnlockAction::class)->execute($organizer, new RequestUnlockData($seat->assignmentId, $scene->roundId(), '  The judge locked before the last entry.  '));

    $request = UnlockRequest::query()->sole();

    expect($request->id)->toBe($id);
    expect($request->status)->toBe(UnlockRequestStatus::Pending);
    expect($request->judge_assignment_id)->toBe($seat->assignmentId);
    expect($request->round_id)->toBe($scene->roundId());
    expect($request->requested_by)->toBe($organizer->id);
    expect($request->reason)->toBe('The judge locked before the last entry.');
    expect($request->answered_by)->toBeNull();
    expect($request->created_at->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
});

it('audits the filing of a request in the same transaction with the reason', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $organizer = JudgingWorld::organizer();

    $id = resolve(RequestUnlockAction::class)->execute($organizer, new RequestUnlockData($seat->assignmentId, $scene->roundId(), '  The judge locked before the last entry.  '));

    $rows = AuditRows::all('judge.unlock_requested');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($organizer->id);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect($rows[0]['reason'])->toBe('The judge locked before the last entry.');
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['request_id' => $id, 'round_id' => $scene->roundId(), 'event_id' => $scene->eventId]));
});

it('writes no filing audit row for a refused request', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $action = resolve(RequestUnlockAction::class);
    $organizer = JudgingWorld::organizer();

    Thrown::by(fn () => $action->execute($organizer, new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'The judge locked before the last entry.')), InvalidJudgingActionException::class);
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    Thrown::by(fn () => $action->execute($organizer, new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'short')), InvalidJudgingActionException::class);
    Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'The judge locked before the last entry.')), ForbiddenException::class);

    expect(AuditRows::count('judge.unlock_requested'))->toBe(0);
    expect(AuditRows::count('auth.denied'))->toBe(1);
});

it('rolls the request back when its audit row cannot be written', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => resolve(RequestUnlockAction::class)->execute(JudgingWorld::organizer(), new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'The judge locked before the last entry.')))->toThrow(RuntimeException::class);
    expect(UnlockRequest::query()->count())->toBe(0);
});

it('refuses a second pending request, a judge who is not locked and a short reason', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $action = resolve(RequestUnlockAction::class);
    $organizer = JudgingWorld::organizer();
    $input = new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'The judge locked before the last entry.');

    expect(Thrown::by(fn () => $action->execute($organizer, $input), InvalidJudgingActionException::class)->problemDetail())->toBe('There is nothing to unlock.');

    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $action->execute($organizer, $input);

    expect(Thrown::by(fn () => $action->execute($organizer, $input), InvalidJudgingActionException::class)->problemDetail())->toBe('The unlock request cannot be filed.');
    expect(Thrown::by(fn () => $action->execute($organizer, new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'short')), InvalidJudgingActionException::class)->problemDetail())->toBe('The reason is too short.');
    expect(UnlockRequest::query()->count())->toBe(1);
});

it('lets only the SSG officer file a request', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);

    $exception = Thrown::by(
        fn () => resolve(RequestUnlockAction::class)->execute(JudgingWorld::user($role), new RequestUnlockData($seat->assignmentId, $scene->roundId(), 'The judge locked before the last entry.')),
        ForbiddenException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(UnlockRequest::query()->count())->toBe(0);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'tabulator' => Role::Tabulator,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('refuses a request for an unknown assignment or a round of another event', function (): void {
    $scene = JudgingWorld::scene();
    $other = JudgingWorld::scene(handlePrefix: 'OTH');
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $action = resolve(RequestUnlockAction::class);

    Thrown::by(fn () => $action->execute(JudgingWorld::organizer(), new RequestUnlockData(987654, $scene->roundId(), 'The judge locked before the last entry.')), NotFoundException::class);
    Thrown::by(fn () => $action->execute(JudgingWorld::organizer(), new RequestUnlockData($seat->assignmentId, $other->roundId(), 'The judge locked before the last entry.')), NotFoundException::class);

    expect(UnlockRequest::query()->count())->toBe(0);
});

it('approves a request, unlocks the judge with the answer as the reason and closes the request', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    $tabulator = JudgingWorld::tabulator();
    JudgingWorld::freezeClock('2026-12-14 10:00:00');

    $status = resolve(AnswerUnlockRequestAction::class)->execute($tabulator, new AnswerUnlockData($request->id, true, 'SSG explained the missed entry.'));

    expect($status)->toBe(UnlockRequestStatus::Approved);

    $answered = UnlockRequest::query()->sole();

    expect($answered->status)->toBe(UnlockRequestStatus::Approved);
    expect($answered->answered_by)->toBe($tabulator->id);
    expect($answered->answered_at?->toIso8601String())->toBe('2026-12-14T10:00:00+00:00');
    expect($answered->answer_reason)->toBe('SSG explained the missed entry.');
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->not->toBeNull();
    expect(AuditRows::all('judge.unlocked')[0]['reason'])->toBe('SSG explained the missed entry.');

    $rows = AuditRows::all('judge.unlock_request_answered');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['actor_type'])->toBe('user');
    expect($rows[0]['actor_id'])->toBe($tabulator->id);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect($rows[0]['reason'])->toBe('SSG explained the missed entry.');
    expect(CanonicalJson::of($rows[0]['before']))->toBe(CanonicalJson::of(['status' => 'pending']));
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['request_id' => $request->id, 'round_id' => $scene->roundId(), 'event_id' => $scene->eventId, 'status' => 'approved']));
});

it('declines a request and leaves the judge locked', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();

    resolve(AnswerUnlockRequestAction::class)->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, false, 'The scores stand as locked.'));

    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Declined);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
    expect(AuditRows::count('judge.unlocked'))->toBe(0);

    $rows = AuditRows::all('judge.unlock_request_answered');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['reason'])->toBe('The scores stand as locked.');
    expect($rows[0]['after']['status'] ?? null)->toBe('declined');
});

it('answers a request once', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    $action = resolve(AnswerUnlockRequestAction::class);
    $action->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, false, 'The scores stand as locked.'));

    $exception = Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, true, 'On second thought, unlock it.')), InvalidJudgingActionException::class);

    expect(Problems::errors($exception))->toBe(['request' => ['COA has already answered this request.']]);
    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Declined);
    expect(JudgeRoundLock::query()->sole()->unlocked_at)->toBeNull();
    expect(AuditRows::count('judge.unlock_request_answered'))->toBe(1);
});

it('keeps the request pending when the unlock itself is refused', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();

    Thrown::by(fn () => resolve(AnswerUnlockRequestAction::class)->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, true, 'SSG explained the missed entry.')), InvalidJudgingActionException::class);

    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Pending);
    expect(AuditRows::count('judge.unlock_request_answered'))->toBe(0);
});

it('rolls the answer, the unlock and the audit rows back when the answer audit row cannot be written', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    JudgingFlow::scoreAndLock($scene, $seat, $scene->roundId(), [9000, 8000, 7000]);
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => resolve(AnswerUnlockRequestAction::class)->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, false, 'The scores stand as locked.')))->toThrow(RuntimeException::class);
    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Pending);
});

it('refuses an unknown request and a short answer', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();
    $action = resolve(AnswerUnlockRequestAction::class);

    Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new AnswerUnlockData(987654, false, 'The scores stand as locked.')), NotFoundException::class);
    Thrown::by(fn () => $action->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, false, 'no')), InvalidJudgingActionException::class);

    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Pending);
});

it('lets only COA answer a request', function (Role $role): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();

    $exception = Thrown::by(
        fn () => resolve(AnswerUnlockRequestAction::class)->execute(JudgingWorld::user($role), new AnswerUnlockData($request->id, true, 'Trying to answer a request.')),
        ForbiddenException::class,
    );

    expect($exception->problemType())->toBe(ProblemType::Forbidden);
    expect(UnlockRequest::query()->sole()->status)->toBe(UnlockRequestStatus::Pending);
    expect(AuditRows::count('auth.denied'))->toBe(1);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
    'volunteer' => Role::Volunteer,
]);

it('keeps an answered request from changing and any request from being deleted', function (): void {
    $scene = JudgingWorld::scene();
    $seat = $scene->seat();
    $request = UnlockRequestFactory::new()->forAssignment($seat->assignmentId)->forRound($scene->roundId())->createOne();

    expect(fn () => $request->delete())->toThrow(ImmutableRecordException::class);
    expect(function () use ($request): void {
        $request->reason = 'Edited later.';
        $request->save();
    })->toThrow(ImmutableRecordException::class);

    resolve(AnswerUnlockRequestAction::class)->execute(JudgingWorld::tabulator(), new AnswerUnlockData($request->id, false, 'The scores stand as locked.'));
    $answered = UnlockRequest::query()->sole();

    expect(function () use ($answered): void {
        $answered->answer_reason = 'Changed my mind.';
        $answered->save();
    })->toThrow(ImmutableRecordException::class);
});
