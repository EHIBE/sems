<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\ApproveResultAction;
use App\Features\Verification\Actions\ReopenResultAction;
use App\Features\Verification\DTOs\ApproveResultData;
use App\Features\Verification\DTOs\ReopenResultData;
use App\Features\Verification\Exceptions\DependentRoundPlayedException;
use App\Features\Verification\Tests\Support\EventFixture;
use App\Features\Verification\Tests\Support\Users;
use App\Features\Verification\Tests\Support\VerificationWorld;
use Database\Factories\RoundFactory;
use Database\Factories\RoundSideFactory;
use Tests\Support\Thrown;

const DEPENDENT_ROUND_JUSTIFICATION = 'The referee sheet shows the other team won.';

/**
 * @return array{event: EventFixture, round1: int, final: int, official: int}
 */
function bracketWithPlayedFinal(VersionState $finalState): array
{
    $event = VerificationWorld::event(entries: 3);
    [$a, $b, $c] = $event->entryIds;

    $round1 = RoundFactory::new()->forEvent($event->eventId)->inSequence(1)->match()->createOne(['name' => 'Round 1']);
    RoundSideFactory::new()->forRound($round1->id, 1)->entry($a)->create();
    RoundSideFactory::new()->forRound($round1->id, 2)->entry($b)->create();
    $final = RoundFactory::new()->forEvent($event->eventId)->inSequence(2)->match()->createOne(['name' => 'Round 2']);
    RoundSideFactory::new()->forRound($final->id, 1)->source($round1->id, SideOutcome::Winner)->create();
    RoundSideFactory::new()->forRound($final->id, 2)->entry($c)->create();

    $official = VerificationWorld::version($event, VersionState::Approved, roundId: $round1->id, entries: [
        ['event_entry_id' => $a, 'rank' => 1, 'raw_score' => '70'],
        ['event_entry_id' => $b, 'rank' => 2, 'raw_score' => '60'],
    ]);
    VerificationWorld::pointRound($round1->id, $official);
    VerificationWorld::version($event, $finalState, roundId: $final->id, entries: [
        ['event_entry_id' => $a, 'rank' => 1],
        ['event_entry_id' => $c, 'rank' => 2],
    ]);

    return ['event' => $event, 'round1' => $round1->id, 'final' => $final->id, 'official' => $official];
}

/**
 * @param  array{event: EventFixture, round1: int, final: int, official: int}  $bracket
 */
function reopenRoundOne(array $bracket, int $winner, int $loser): int
{
    return resolve(ReopenResultAction::class)->execute(Users::tabulator(), new ReopenResultData($bracket['official'], 1, DEPENDENT_ROUND_JUSTIFICATION, [
        new ResultEntryData($winner, EntryStatus::Competing, 1, 65000),
        new ResultEntryData($loser, EntryStatus::Competing, 2, 64000),
    ]))->id;
}

it('refuses to change the winner of a round whose winner already played the next round', function (): void {
    $bracket = bracketWithPlayedFinal(VersionState::Approved);
    [$a, $b] = $bracket['event']->entryIds;
    $revision = reopenRoundOne($bracket, $b, $a);

    $thrown = Thrown::by(
        fn (): mixed => resolve(ApproveResultAction::class)->execute(Users::tabulator(), new ApproveResultData($revision, 2)),
        DependentRoundPlayedException::class,
    );

    expect($thrown->getMessage())->toBe('The winner of Round 1 cannot change while Round 2 has a result. Reopen Round 2 first.')
        ->and(VerificationWorld::roundOfficialVersion($bracket['round1']))->toBe($bracket['official'])
        ->and(VerificationWorld::stateOf($revision))->toBe('reopened');
});

it('changes the winner once the next round is reopened', function (): void {
    $bracket = bracketWithPlayedFinal(VersionState::Reopened);
    [$a, $b] = $bracket['event']->entryIds;
    $revision = reopenRoundOne($bracket, $b, $a);

    resolve(ApproveResultAction::class)->execute(Users::tabulator(), new ApproveResultData($revision, 2));

    expect(VerificationWorld::roundOfficialVersion($bracket['round1']))->toBe($revision);
});

it('lets a correction that keeps the same winner through', function (): void {
    $bracket = bracketWithPlayedFinal(VersionState::Approved);
    [$a, $b] = $bracket['event']->entryIds;
    $revision = reopenRoundOne($bracket, $a, $b);

    resolve(ApproveResultAction::class)->execute(Users::tabulator(), new ApproveResultData($revision, 2));

    expect(VerificationWorld::roundOfficialVersion($bracket['round1']))->toBe($revision);
});
