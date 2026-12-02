<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Events\Enums\RoundRule;
use App\Features\Scoring\Actions\AddTiebreakerRoundAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Exceptions\ForbiddenException;
use App\Features\Scoring\Exceptions\InvalidRoundException;
use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Support\RoundScope;
use App\Features\Scoring\Tests\Support\AuditLogReader;
use App\Features\Scoring\Tests\Support\RoundInputs;
use App\Features\Scoring\Tests\Support\ScoringWorld;

function tiebreakerTabulator(): User
{
    return User::factory()->tabulator()->create();
}

it('adds a judged tiebreaker round with only the tied entries after the last round and audits it', function (): void {
    $event = ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12, 13, 14], isJudged: true);
    Round::factory()->forEvent(7)->judged()->inSequence(3)->create();
    $tabulator = tiebreakerTabulator();

    $round = resolve(AddTiebreakerRoundAction::class)->execute($tabulator->toActorData(), 7, [13, 12]);

    expect([$round->name, $round->sequence, $round->kind, $round->isTiebreaker, $round->entryOrder])->toBe(['Tiebreaker 1', 4, RoundKind::Judged, true, [13, 12]])
        ->and(resolve(RoundScope::class)->resultRoundId($event, $round))->toBe($round->id)
        ->and(AuditLogReader::all()[0]['action'])->toBe('tiebreaker.opened');
});

it('keeps the main judged round as the final ranking when a tiebreaker round is added', function (): void {
    $event = ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12], isJudged: true);
    $main = Round::factory()->forEvent(7)->judged()->inSequence(1)->create();

    resolve(AddTiebreakerRoundAction::class)->execute(tiebreakerTabulator()->toActorData(), 7, [11, 12]);

    expect(resolve(RoundScope::class)->resultRoundId($event, resolve(RoundCatalog::class)->find($main->id) ?? throw new RuntimeException))->toBeNull()
        ->and($event->roundRule)->toBe(RoundRule::None);
});

it('refuses an event that is not judged and entries that are not a real tie group', function (): void {
    ScoringWorld::event($catalog = ScoringWorld::catalog(), 7, [11, 12, 13], isJudged: true);
    ScoringWorld::event($catalog, 8, [21, 22]);
    $add = fn (int $eventId, int ...$entryIds) => resolve(AddTiebreakerRoundAction::class)->execute(tiebreakerTabulator()->toActorData(), $eventId, array_values($entryIds));

    expect(fn () => $add(8, 21, 22))->toThrow(InvalidRoundException::class, 'needs a judged event')
        ->and(fn () => $add(7, 11))->toThrow(InvalidRoundException::class, 'two or more different entries')
        ->and(fn () => $add(7, 11, 11))->toThrow(InvalidRoundException::class, 'two or more different entries')
        ->and(fn () => $add(7, 11, 21))->toThrow(InvalidRoundException::class, 'two or more different entries');

    expect(Round::query()->count())->toBe(0);
});

it('refuses every role but COA and audits the attempt', function (User $user): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12], isJudged: true);

    expect(fn () => resolve(AddTiebreakerRoundAction::class)->execute($user->toActorData(), 7, [11, 12]))
        ->toThrow(ForbiddenException::class, 'Only COA can open a tiebreaker round.');

    expect(Round::query()->count())->toBe(0)
        ->and(AuditLogReader::all()[0]['reason'] ?? null)->toBe('scoring.add_tiebreaker_round');
})->with([
    'organizer' => fn (): User => User::factory()->organizer()->create(),
    'admin' => fn (): User => User::factory()->admin()->create(),
    'publication' => fn (): User => User::factory()->publication()->create(),
    'volunteer' => fn (): User => User::factory()->volunteer()->create(),
]);

it('refuses to edit a tiebreaker round through the round form', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12, 13], isJudged: true);
    $round = resolve(AddTiebreakerRoundAction::class)->execute(tiebreakerTabulator()->toActorData(), 7, [11, 12]);

    expect(fn () => resolve(SaveRoundAction::class)->execute(User::factory()->organizer()->create()->toActorData(), RoundInputs::make(sequence: $round->sequence, kind: RoundKind::Judged, entryOrder: [11, 12, 13], id: $round->id)))
        ->toThrow(InvalidRoundException::class, 'A tiebreaker round keeps its tied entries.');
});

it('refuses a second tiebreaker while one of the event still waits for its result', function (): void {
    ScoringWorld::event(ScoringWorld::catalog(), 7, [11, 12, 13], isJudged: true);
    $add = fn () => resolve(AddTiebreakerRoundAction::class)->execute(tiebreakerTabulator()->toActorData(), 7, [11, 12]);
    $first = $add();

    expect($add)->toThrow(InvalidRoundException::class, 'still waiting for its approved result');

    Round::query()->whereKey($first->id)->update(['official_version_id' => ScoringWorld::resultVersion(7, $first->id)]);

    expect($add()->name)->toBe('Tiebreaker 2');
});
