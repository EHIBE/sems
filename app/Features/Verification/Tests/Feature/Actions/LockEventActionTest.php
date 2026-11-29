<?php

declare(strict_types=1);

use App\Features\Events\Enums\RoundRule;
use App\Features\Scoring\Enums\BracketSide;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\LockEventAction;
use App\Features\Verification\Enums\VerificationDecision;
use App\Features\Verification\Events\ResultLocked;
use App\Features\Verification\Exceptions\ForbiddenException;
use App\Features\Verification\Exceptions\LockBlockedException;
use App\Features\Verification\Exceptions\NotFoundException;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\AuditRows;
use App\Features\Verification\Tests\Support\FailingAuditRecorder;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditRecorder;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Support\Thrown;

function verificationLockAction(): LockEventAction
{
    return resolve(LockEventAction::class);
}

it('locks the final ranking and the event', function (): void {
    Event::fake([ResultLocked::class]);
    VerificationWorld::freezeClock('2026-12-14 09:00:00');
    $event = VerificationWorld::event();
    $tabulator = Users::tabulator();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);

    $locked = verificationLockAction()->execute($tabulator, $event->eventId);

    expect($locked)->toHaveCount(1);
    expect($locked[0]->id)->toBe($final);
    expect($locked[0]->state)->toBe(VersionState::Locked);
    expect($locked[0]->lockedAt?->toIso8601String())->toBe('2026-12-14T09:00:00+00:00');
    expect(VerificationWorld::lockedAt($event->eventId))->not->toBeNull();

    $decision = Decision::query()->sole();

    expect($decision->decision)->toBe(VerificationDecision::Locked);
    expect($decision->decided_by)->toBe($tabulator->id);
    expect($decision->from_state)->toBe(VersionState::Approved);
    expect($decision->to_state)->toBe(VersionState::Locked);
    expect(AuditRows::actions())->toBe(['result.locked', 'event.updated']);

    Event::assertDispatched(
        ResultLocked::class,
        static fn (ResultLocked $dispatched): bool => $dispatched->versionId === $final
            && $dispatched->eventId === $event->eventId
            && $dispatched->editionId === $event->editionId
            && $dispatched->lockedByUserId === $tabulator->id,
    );
});

it('locks every approved round result with the final ranking', function (): void {
    $event = VerificationWorld::event();
    $roundOne = VerificationWorld::round($event->eventId, 1);
    $roundTwo = VerificationWorld::round($event->eventId, 2);
    $final = VerificationWorld::version($event, VersionState::Approved);
    $firstResult = VerificationWorld::version($event, VersionState::Approved, roundId: $roundOne);
    $secondResult = VerificationWorld::version($event, VersionState::Approved, roundId: $roundTwo);
    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::pointRound($roundOne, $firstResult);
    VerificationWorld::pointRound($roundTwo, $secondResult);

    $locked = verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    expect(array_map(static fn (ResultVersionData $version): int => $version->id, $locked))->toBe([$final, $firstResult, $secondResult]);
    expect(VerificationWorld::stateOf($final))->toBe('locked');
    expect(VerificationWorld::stateOf($firstResult))->toBe('locked');
    expect(VerificationWorld::stateOf($secondResult))->toBe('locked');
    expect(Decision::query()->count())->toBe(3);
});

it('locks a judged event whose only judged round is tabulated into the final ranking', function (): void {
    $event = VerificationWorld::event();
    RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->judged()->createOne(['name' => 'Final round']);
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);

    $locked = verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    expect(array_map(static fn (ResultVersionData $version): int => $version->id, $locked))->toBe([$final]);
    expect(VerificationWorld::stateOf($final))->toBe('locked');
    expect(VerificationWorld::lockedAt($event->eventId))->not->toBeNull();
});

it('locks a judged event whose last judged round feeds the final ranking and still asks for the earlier judged round', function (): void {
    $event = VerificationWorld::event();
    DB::table('events')->where('id', $event->eventId)->update(['round_rule' => RoundRule::LastRoundOnly->value]);
    $heat = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->judged()->createOne(['name' => 'Preliminary'])->id;
    RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->judged()->createOne(['name' => 'Finals night']);
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemDetail())->toContain('Round Preliminary has no approved result');
    expect($exception->problemDetail())->not->toContain('Finals night');

    $heatResult = VerificationWorld::version($event, VersionState::Approved, roundId: $heat);
    VerificationWorld::pointRound($heat, $heatResult);

    expect(verificationLockAction()->execute(Users::tabulator(), $event->eventId))->toHaveCount(2);
});

it('locks a double elimination event without its grand final reset once the winners champion wins the grand final', function (bool $winnersChampionWins): void {
    $event = VerificationWorld::event(entries: 2);
    [$first, $second] = $event->entryIds;
    $opening = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->inBracket(BracketSide::Winners, 1, 1)->createOne(['name' => 'Winners Final']);
    RoundSideFactory::new()->forRound($opening->id, 1)->entry($first)->create();
    RoundSideFactory::new()->forRound($opening->id, 2)->entry($second)->create();
    $grandFinal = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->inBracket(BracketSide::GrandFinal, 1, 1)->createOne(['name' => 'Grand Final']);
    RoundSideFactory::new()->forRound($grandFinal->id, 1)->source($opening->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($grandFinal->id, 2)->source($opening->id, SideOutcome::Loser)->create();
    $reset = RoundFactory::new()->forEvent($event->eventId)->inSequence(3)->inBracket(BracketSide::GrandFinal, 2, 1, isConditional: true)->createOne(['name' => 'Grand Final Reset']);
    RoundSideFactory::new()->forRound($reset->id, 1)->source($grandFinal->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($reset->id, 2)->source($grandFinal->id, SideOutcome::Loser)->create();
    VerificationWorld::pointRound($opening->id, VerificationWorld::version($event, VersionState::Approved, roundId: $opening->id, order: [$first, $second]));
    VerificationWorld::pointRound($grandFinal->id, VerificationWorld::version($event, VersionState::Approved, roundId: $grandFinal->id, order: $winnersChampionWins ? [$first, $second] : [$second, $first]));
    VerificationWorld::point($event->eventId, VerificationWorld::version($event, VersionState::Approved));

    $attempt = fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    if ($winnersChampionWins) {
        expect($attempt())->toHaveCount(3);

        return;
    }

    expect(Thrown::by($attempt, LockBlockedException::class)->problemExtensions()['blocking'] ?? null)->toBe(['Round Grand Final Reset has no approved result']);
})->with(['the winners champion wins' => [true], 'the losers champion wins' => [false]]);

it('refuses to lock while a defined round has no result at all and locks nothing', function (): void {
    $event = VerificationWorld::event();
    $roundOne = VerificationWorld::round($event->eventId, 1, name: 'Heat 1');
    VerificationWorld::round($event->eventId, 2, name: 'Heat 2');
    $final = VerificationWorld::version($event, VersionState::Approved);
    $firstResult = VerificationWorld::version($event, VersionState::Approved, roundId: $roundOne);
    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::pointRound($roundOne, $firstResult);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe(['Round Heat 2 has no approved result']);
    expect($exception->problemType()->status())->toBe(409);
    expect(VerificationWorld::stateOf($final))->toBe('approved');
    expect(VerificationWorld::stateOf($firstResult))->toBe('approved');
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
    expect(Decision::query()->count())->toBe(0);
});

it('names every blocking round and the missing final ranking together', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::round($event->eventId, 1, name: 'Heat 1');
    VerificationWorld::round($event->eventId, 2, name: 'Heat 2');

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe([
        'The final ranking has no approved result',
        'Round Heat 1 has no approved result',
        'Round Heat 2 has no approved result',
    ]);
});

it('refuses to lock an event without a final ranking', function (): void {
    $event = VerificationWorld::event();

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe(['The final ranking has no approved result']);
    expect($exception->problemType()->status())->toBe(409);
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
});

it('refuses to lock while the final ranking is still waiting for COA', function (VersionState $state, string $phrase): void {
    $event = VerificationWorld::event();
    VerificationWorld::version($event, $state);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe([$phrase]);
    expect(Decision::query()->count())->toBe(0);
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
})->with([
    'submitted' => [VersionState::Submitted, 'The final ranking has no approved result'],
    'under review' => [VersionState::UnderReview, 'The final ranking has no approved result'],
    'rejected' => [VersionState::Rejected, 'The final ranking has no approved result'],
]);

it('refuses to lock while a round result is not approved and locks nothing', function (VersionState $state): void {
    $event = VerificationWorld::event();
    $round = VerificationWorld::round($event->eventId, name: 'Semifinal');
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::version($event, $state, roundId: $round);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe(['Round Semifinal has no approved result']);
    expect(VerificationWorld::stateOf($final))->toBe('approved');
    expect(Decision::query()->count())->toBe(0);
})->with([
    'submitted' => VersionState::Submitted,
    'under review' => VersionState::UnderReview,
    'rejected' => VersionState::Rejected,
]);

it('refuses to lock while a newer result is waiting beside the approved one', function (): void {
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::version($event, VersionState::Reopened, number: 2, reopenedFrom: $final);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe(['The final ranking has a newer result that is Reopened']);
});

it('locks when the newest result is a discarded reopen of the approved one', function (): void {
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);
    VerificationWorld::version($event, VersionState::Discarded, number: 2, reopenedFrom: $final);

    $locked = verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    expect($locked[0]->id)->toBe($final);
});

it('refuses to lock an event that is already locked', function (): void {
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);
    verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->getMessage())->toBe('The event is already locked.');
    expect(Decision::query()->count())->toBe(1);
});

it('marks the event as locked when its results are already locked and the event is not', function (): void {
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Locked);
    VerificationWorld::point($event->eventId, $final);

    $locked = verificationLockAction()->execute(Users::tabulator(), $event->eventId);

    expect($locked)->toBe([]);
    expect(VerificationWorld::lockedAt($event->eventId))->not->toBeNull();
});

it('answers not found for an event that does not exist', function (): void {
    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), 999999), NotFoundException::class);

    expect($exception->problemType()->status())->toBe(404);
});

it('refuses every actor but a COA member and audits the denial against the event', function (string $name): void {
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);

    Thrown::by(fn (): array => verificationLockAction()->execute(Users::named($name), $event->eventId), ForbiddenException::class);

    $denied = AuditRows::all('auth.denied');

    expect($denied)->toHaveCount(1);
    expect($denied[0]['subject_type'])->toBe('event');
    expect($denied[0]['subject_id'])->toBe($event->eventId);
    expect($denied[0]['reason'])->toBe('verification.lock');
    expect(VerificationWorld::stateOf($final))->toBe('approved');
})->with(['admin', 'organizer', 'publication', 'volunteer', 'system', 'judge']);

it('locks nothing when the event cannot be marked as locked', function (): void {
    Event::fake([ResultLocked::class]);
    $event = VerificationWorld::event();
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);
    app()->instance(AuditRecorder::class, new FailingAuditRecorder(resolve(AuditRecorder::class), AuditAction::EventUpdated));

    expect(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId))->toThrow(RuntimeException::class);

    expect(VerificationWorld::stateOf($final))->toBe('approved');
    expect(VerificationWorld::lockedAt($event->eventId))->toBeNull();
    expect(Decision::query()->count())->toBe(0);
    Event::assertNotDispatched(ResultLocked::class);
});

it('names a round that is already called Round once in the blocking list', function (): void {
    $event = VerificationWorld::event();
    VerificationWorld::round($event->eventId, 1, 'Round 1');
    $final = VerificationWorld::version($event, VersionState::Approved);
    VerificationWorld::point($event->eventId, $final);

    $exception = Thrown::by(fn (): array => verificationLockAction()->execute(Users::tabulator(), $event->eventId), LockBlockedException::class);

    expect($exception->problemExtensions()['blocking'] ?? null)->toBe(['Round 1 has no approved result']);
});
