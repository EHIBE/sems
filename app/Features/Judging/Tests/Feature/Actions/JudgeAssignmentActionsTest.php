<?php

declare(strict_types=1);

use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\LoginJudgeAction;
use App\Features\Judging\Actions\RemoveJudgeAssignmentAction;
use App\Features\Judging\Actions\ResetJudgePinAction;
use App\Features\Judging\Actions\UnlockJudgeAccountAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\LoginJudgeData;
use App\Features\Judging\Exceptions\ForbiddenException;
use App\Features\Judging\Exceptions\InvalidCredentialsException;
use App\Features\Judging\Exceptions\InvalidJudgingActionException;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Tests\Support\AuditRows;
use App\Features\Judging\Tests\Support\FailingAuditRecorder;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Judging\Tests\Support\Problems;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Core\Problems\ProblemType;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Database\Factories\JudgeFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\CanonicalJson;
use Tests\Support\Thrown;

beforeEach(function (): void {
    JudgingWorld::freezeClock();
});

it('creates the judge and the assignment and returns the pin once', function (): void {
    $scene = JudgingWorld::scene(judges: 0);
    $actor = JudgingWorld::user(Role::Organizer);

    $issued = resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($scene->eventId, 'hys-j09 ', 'Judge Reyes', 'Cultural office'));

    expect($issued->handle)->toBe('HYS-J09');
    expect($issued->name)->toBe('Judge Reyes');
    expect($issued->affiliation)->toBe('Cultural office');
    expect($issued->eventId)->toBe($scene->eventId);
    expect($issued->pin)->toMatch('/^\d{6}$/');

    $judge = Judge::query()->sole();
    $assignment = JudgeAssignment::query()->sole();

    expect($judge->handle)->toBe('HYS-J09');
    expect($assignment->judge_id)->toBe($judge->id);
    expect($assignment->judging_setup_id)->toBe($scene->setupId);
    expect($assignment->removed_at)->toBeNull();
    expect($assignment->pin_issued_at->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect(Hash::check($issued->pin, $assignment->pin_hash))->toBeTrue();
    expect($assignment->pin_hash)->not->toBe($issued->pin);
});

it('never stores or audits the pin in plain text', function (): void {
    $scene = JudgingWorld::scene(judges: 0);

    $issued = resolve(AssignJudgeAction::class)->execute(JudgingWorld::user(Role::Organizer), new AssignJudgeData($scene->eventId, 'HYS-J09', 'Judge Reyes', null));

    $rows = AuditRows::all('judge.assigned');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['subject_type'])->toBe('judge_assignment');
    expect($rows[0]['subject_id'])->toBe($issued->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['judge_id' => $issued->judgeId, 'handle' => 'HYS-J09', 'event_id' => $scene->eventId, 'new_judge' => true]));
    expect(json_encode(DB::table('audit_log')->get()))->not->toContain($issued->pin);
    expect(json_encode(DB::table('judge_assignments')->get()))->not->toContain($issued->pin);
    expect(json_encode(DB::table('judges')->get()))->not->toContain($issued->pin);
});

it('draws a random pin for every judge', function (): void {
    $scene = JudgingWorld::scene(judges: 0);
    $pins = [];

    for ($number = 1; $number <= 12; $number++) {
        $pins[] = resolve(AssignJudgeAction::class)->execute(JudgingWorld::user(Role::Organizer), new AssignJudgeData($scene->eventId, "HYS-X{$number}", "Judge {$number}", null))->pin;
    }

    expect(count(array_unique($pins)))->toBeGreaterThan(6);
});

it('asks for a name when the handle is new and reuses the judge when the handle exists', function (): void {
    $first = JudgingWorld::scene(judges: 0);
    $second = JudgingWorld::scene(judges: 0, handlePrefix: 'OTH');
    $actor = JudgingWorld::user(Role::Organizer);

    $exception = Thrown::by(fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($first->eventId, 'HYS-J01', null, null)), InvalidJudgingActionException::class);

    expect(Problems::errors($exception))->toBe(['name' => ['A name is required for a new judge.']]);
    expect(Judge::query()->count())->toBe(0);

    $one = resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($first->eventId, 'HYS-J01', 'Judge Reyes', null));
    $two = resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($second->eventId, 'hys-j01', 'Another name', 'Another office'));

    expect(Judge::query()->count())->toBe(1);
    expect($two->judgeId)->toBe($one->judgeId);
    expect($two->name)->toBe('Judge Reyes');
    expect(JudgeAssignment::query()->count())->toBe(2);
    expect($two->pin)->not->toBe($one->pin);
    expect(AuditRows::all('judge.assigned')[1]['after']['new_judge'] ?? null)->toBeFalse();
});

it('refuses a judge that is already assigned to the event', function (): void {
    $scene = JudgingWorld::scene(judges: 1);

    $exception = Thrown::by(
        fn () => resolve(AssignJudgeAction::class)->execute(JudgingWorld::user(Role::Organizer), new AssignJudgeData($scene->eventId, $scene->seat()->handle, null, null)),
        InvalidJudgingActionException::class,
    );

    expect(Problems::errors($exception))->toBe(['handle' => ['HYS-J01 is already a judge of this event.']]);
    expect(JudgeAssignment::query()->count())->toBe(1);
});

it('assigns a removed judge again with a new pin while the judge has no scores', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    $issued = resolve(AssignJudgeAction::class)->execute(JudgingWorld::user(Role::Organizer), new AssignJudgeData($scene->eventId, $seat->handle, null, null));

    expect($issued->assignmentId)->toBe($seat->assignmentId);
    expect(JudgeAssignment::query()->sole()->removed_at)->toBeNull();
    expect(Hash::check($issued->pin, JudgeAssignment::query()->sole()->pin_hash))->toBeTrue();
});

it('refuses to assign a judge again who was removed after scoring started', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    JudgingWorld::fillScores($scene, $seat, $scene->roundId());
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);

    Thrown::by(
        fn () => resolve(AssignJudgeAction::class)->execute(JudgingWorld::user(Role::Organizer), new AssignJudgeData($scene->eventId, $seat->handle, null, null)),
        InvalidJudgingActionException::class,
    );

    expect(JudgeAssignment::query()->sole()->removed_at)->not->toBeNull();
});

it('refuses an invalid handle, a long name and an event that is not judged', function (): void {
    $scene = JudgingWorld::scene(judges: 0);
    $plain = EventFactory::new()->forEdition($scene->editionId)->createOne();
    $actor = JudgingWorld::user(Role::Organizer);

    $handle = Thrown::by(fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($scene->eventId, 'bad handle!', 'Judge', null)), InvalidJudgingActionException::class);
    $name = Thrown::by(fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($scene->eventId, 'HYS-J01', str_repeat('n', 256), null)), InvalidJudgingActionException::class);
    $event = Thrown::by(fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($plain->id, 'HYS-J01', 'Judge', null)), InvalidJudgingActionException::class);
    $missing = Thrown::by(fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData(987654, 'HYS-J01', 'Judge', null)), NotFoundException::class);

    expect(array_keys(Problems::errors($handle)))->toBe(['handle']);
    expect(array_keys(Problems::errors($name)))->toBe(['name']);
    expect(array_keys(Problems::errors($event)))->toBe(['event_id']);
    expect($missing->problemType())->toBe(ProblemType::NotFound);
    expect(Judge::query()->count())->toBe(0);
});

it('lets only the SSG officer and the JPG administrator manage judges', function (Role $role, bool $allowed): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $actor = JudgingWorld::user($role);
    $assign = fn () => resolve(AssignJudgeAction::class)->execute($actor, new AssignJudgeData($scene->eventId, 'HYS-NEW', 'New judge', null));
    $reset = fn () => resolve(ResetJudgePinAction::class)->execute($actor, $seat->assignmentId);
    $remove = fn () => resolve(RemoveJudgeAssignmentAction::class)->execute($actor, $seat->assignmentId);
    $unlock = fn () => resolve(UnlockJudgeAccountAction::class)->execute($actor, $seat->judgeId);

    if ($allowed) {
        expect($assign()->handle)->toBe('HYS-NEW');
        expect($reset()->handle)->toBe($seat->handle);
        $unlock();
        $remove();
        expect(JudgeAssignment::query()->whereKey($seat->assignmentId)->sole()->removed_at)->not->toBeNull();

        return;
    }

    foreach ([$assign, $reset, $remove, $unlock] as $attempt) {
        expect(Thrown::by($attempt, ForbiddenException::class)->problemType())->toBe(ProblemType::Forbidden);
    }

    expect(AuditRows::count('auth.denied'))->toBe(4);
    expect(JudgeAssignment::query()->count())->toBe(1);
    expect(JudgeAssignment::query()->sole()->removed_at)->toBeNull();
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, true],
    'tabulator' => [Role::Tabulator, false],
    'publication' => [Role::Publication, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('resets the pin, revokes the tokens of the judge for that event and audits the reset', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $other = JudgingWorld::scene(judges: 0, handlePrefix: 'OTH');
    $seat = $scene->seat();
    $oldHash = JudgeAssignment::query()->sole()->pin_hash;
    JudgingWorld::token($seat);
    $judge = Judge::query()->findOrFail($seat->judgeId);
    $judge->createToken('other-event', [TokenAbilities::judgeEvent($other->eventId)], CarbonImmutable::parse('2027-01-01', 'UTC'));

    $issued = resolve(ResetJudgePinAction::class)->execute(JudgingWorld::user(Role::Organizer), $seat->assignmentId);

    expect($issued->pin)->toMatch('/^\d{6}$/');
    expect($issued->assignmentId)->toBe($seat->assignmentId);

    $assignment = JudgeAssignment::query()->sole();

    expect($assignment->pin_hash)->not->toBe($oldHash);
    expect(Hash::check($issued->pin, $assignment->pin_hash))->toBeTrue();
    expect(PersonalAccessToken::query()->count())->toBe(1);
    expect(PersonalAccessToken::query()->sole()->getAttribute('name'))->toBe('other-event');

    $rows = AuditRows::all('judge.pin_reset');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect(json_encode(DB::table('audit_log')->get()))->not->toContain($issued->pin);
});

it('clears the lockout on a pin reset so the new pin signs the judge in at once and the old pin fails', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();

    for ($attempt = 1; $attempt <= LoginJudgeAction::MAX_FAILURES; $attempt++) {
        Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($seat->handle, '000000')), Throwable::class);
    }

    $lockedUntil = Judge::query()->findOrFail($seat->judgeId)->locked_until;

    expect($lockedUntil)->not->toBeNull();

    $issued = resolve(ResetJudgePinAction::class)->execute(JudgingWorld::user(Role::Organizer), $seat->assignmentId);
    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect($judge->failed_attempts)->toBe(0);
    expect($judge->locked_until)->toBeNull();

    $row = AuditRows::all('judge.pin_reset')[0];

    expect(CanonicalJson::of($row['before']))->toBe(CanonicalJson::of(['failed_attempts' => LoginJudgeAction::MAX_FAILURES, 'locked_until' => $lockedUntil?->utc()->toIso8601String()]));
    expect(CanonicalJson::of($row['after']))->toBe(CanonicalJson::of(['judge_id' => $seat->judgeId, 'handle' => $seat->handle, 'event_id' => $scene->eventId, 'lockout_cleared' => true]));
    expect(Thrown::by(fn () => resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($seat->handle, $seat->pin)), InvalidCredentialsException::class)->problemType())->toBe(ProblemType::Unauthenticated);
    expect(resolve(LoginJudgeAction::class)->execute(new LoginJudgeData($seat->handle, $issued->pin))->handle)->toBe($seat->handle);
});

it('rolls the new pin and the lockout clear back when the reset audit row cannot be written', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    $oldHash = JudgeAssignment::query()->sole()->pin_hash;
    Judge::query()->whereKey($seat->judgeId)->update(['failed_attempts' => 5, 'locked_until' => '2026-12-14 06:10:00']);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder);

    expect(fn () => resolve(ResetJudgePinAction::class)->execute(JudgingWorld::user(Role::Organizer), $seat->assignmentId))->toThrow(RuntimeException::class);

    $judge = Judge::query()->findOrFail($seat->judgeId);

    expect(JudgeAssignment::query()->sole()->pin_hash)->toBe($oldHash);
    expect($judge->failed_attempts)->toBe(5);
    expect($judge->locked_until)->not->toBeNull();
});

it('refuses to reset the pin of a removed assignment and of an unknown one', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $seat = $scene->seat();
    JudgeAssignment::query()->whereKey($seat->assignmentId)->update(['removed_at' => '2026-12-13 00:00:00']);
    $actor = JudgingWorld::user(Role::Organizer);

    expect(Thrown::by(fn () => resolve(ResetJudgePinAction::class)->execute($actor, $seat->assignmentId), InvalidJudgingActionException::class)->problemType())->toBe(ProblemType::ValidationFailed);
    expect(Thrown::by(fn () => resolve(ResetJudgePinAction::class)->execute($actor, 987654), NotFoundException::class)->problemType())->toBe(ProblemType::NotFound);
});

it('removes an assignment before any round opens, revokes its tokens and audits it', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    $seat = $scene->seat(1);
    JudgingWorld::token($seat);
    JudgingWorld::token($scene->seat(0));

    $removedAt = resolve(RemoveJudgeAssignmentAction::class)->execute(JudgingWorld::user(Role::Organizer), $seat->assignmentId);

    expect($removedAt->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');

    $assignment = JudgeAssignment::query()->whereKey($seat->assignmentId)->sole();

    expect($assignment->removed_at?->toIso8601String())->toBe('2026-12-14T06:00:00+00:00');
    expect(JudgeAssignment::query()->whereNull('removed_at')->count())->toBe(1);
    expect(PersonalAccessToken::query()->where('tokenable_id', $seat->judgeId)->count())->toBe(0);
    expect(PersonalAccessToken::query()->count())->toBe(1);

    $rows = AuditRows::all('judge.assignment_removed');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['subject_id'])->toBe($seat->assignmentId);
    expect($rows[0]['edition_id'])->toBe($scene->editionId);
    expect(CanonicalJson::of($rows[0]['before']))->toBe(CanonicalJson::of(['active' => true]));
});

it('refuses to remove an assignment once a round has opened', function (): void {
    $scene = JudgingWorld::scene(judges: 2);
    JudgingWorld::fillScores($scene, $scene->seat(0), $scene->roundId());

    $exception = Thrown::by(
        fn () => resolve(RemoveJudgeAssignmentAction::class)->execute(JudgingWorld::user(Role::Organizer), $scene->seat(1)->assignmentId),
        InvalidJudgingActionException::class,
    );

    expect(array_keys(Problems::errors($exception)))->toBe(['assignment']);
    expect(JudgeAssignment::query()->whereNull('removed_at')->count())->toBe(2);
    expect(AuditRows::count('judge.assignment_removed'))->toBe(0);
});

it('refuses to remove the same assignment twice', function (): void {
    $scene = JudgingWorld::scene(judges: 1);
    $actor = JudgingWorld::user(Role::Organizer);
    resolve(RemoveJudgeAssignmentAction::class)->execute($actor, $scene->seat()->assignmentId);

    Thrown::by(fn () => resolve(RemoveJudgeAssignmentAction::class)->execute($actor, $scene->seat()->assignmentId), InvalidJudgingActionException::class);

    expect(AuditRows::count('judge.assignment_removed'))->toBe(1);
});

it('clears the lockout of a judge and audits it', function (): void {
    $judge = JudgeFactory::new()->lockedOutUntil(CarbonImmutable::parse('2026-12-14 06:10:00', 'UTC'))->createOne();
    $actor = JudgingWorld::user(Role::Organizer);

    expect(resolve(UnlockJudgeAccountAction::class)->execute($actor, $judge->id))->toBeTrue();

    $fresh = Judge::query()->findOrFail($judge->id);

    expect($fresh->failed_attempts)->toBe(0);
    expect($fresh->locked_until)->toBeNull();

    $rows = AuditRows::all('account.updated');

    expect($rows)->toHaveCount(1);
    expect($rows[0]['subject_type'])->toBe('judge');
    expect($rows[0]['subject_id'])->toBe($judge->id);
    expect(CanonicalJson::of($rows[0]['before']))->toBe(CanonicalJson::of(['failed_attempts' => 5, 'locked_until' => '2026-12-14T06:10:00+00:00']));
    expect(CanonicalJson::of($rows[0]['after']))->toBe(CanonicalJson::of(['failed_attempts' => 0, 'locked_until' => null, 'handle' => $judge->handle]));
});

it('leaves a judge that is not locked out alone and writes no audit row', function (): void {
    $judge = JudgeFactory::new()->createOne();

    expect(resolve(UnlockJudgeAccountAction::class)->execute(JudgingWorld::user(Role::Admin), $judge->id))->toBeFalse();
    expect(AuditRows::count('account.updated'))->toBe(0);
});

it('refuses to unlock an unknown judge', function (): void {
    $exception = Thrown::by(fn () => resolve(UnlockJudgeAccountAction::class)->execute(JudgingWorld::user(Role::Organizer), 987654), NotFoundException::class);

    expect($exception->problemType())->toBe(ProblemType::NotFound);
});
