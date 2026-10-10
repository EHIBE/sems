<?php

declare(strict_types=1);

use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\PurgeVerificationAction;
use App\Features\Verification\Models\Claim;
use App\Features\Verification\Models\Decision;
use App\Features\Verification\Tests\Support\VerificationWorld;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Database\Factories\ClaimFactory;
use Database\Factories\DecisionFactory;
use Database\Factories\EditionFactory;
use Illuminate\Container\Container;

it('deletes the claims and decisions of the events of the edition and leaves other editions alone', function (): void {
    $rehearsalEdition = EditionFactory::new()->rehearsal()->active()->createOne()->id;
    $rehearsal = VerificationWorld::event($rehearsalEdition);
    $real = VerificationWorld::event();
    $rehearsalRound = VerificationWorld::round($rehearsal->eventId);
    $rehearsalVersion = VerificationWorld::version($rehearsal, VersionState::UnderReview);
    $rehearsalRoundVersion = VerificationWorld::version($rehearsal, VersionState::Approved, roundId: $rehearsalRound);
    $realVersion = VerificationWorld::version($real, VersionState::UnderReview);
    ClaimFactory::new()->forVersion($rehearsalVersion)->createOne();
    ClaimFactory::new()->forVersion($realVersion)->createOne();
    DecisionFactory::new()->forVersion($rehearsalVersion)->createOne();
    DecisionFactory::new()->forVersion($rehearsalRoundVersion)->note('A note on a round.')->createOne();
    DecisionFactory::new()->forVersion($realVersion)->createOne();

    resolve(PurgeVerificationAction::class)->execute($rehearsalEdition);

    expect(Claim::query()->pluck('result_version_id')->all())->toBe([$realVersion]);
    expect(Decision::query()->pluck('result_version_id')->all())->toBe([$realVersion]);
});

it('does nothing for an edition without events', function (): void {
    $editionId = EditionFactory::new()->rehearsal()->active()->createOne()->id;
    $real = VerificationWorld::event();
    DecisionFactory::new()->forVersion(VerificationWorld::version($real))->createOne();

    resolve(PurgeVerificationAction::class)->execute($editionId);

    expect(Decision::query()->count())->toBe(1);
});

it('runs at position 15, before the results are removed', function (): void {
    $position = new ReflectionClass(PurgeVerificationAction::class)->getAttributes(PurgeOrder::class)[0]->newInstance()->position;
    $tagged = [];

    foreach (Container::getInstance()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $tagged[] = $purger::class;
        }
    }

    expect($position)->toBe(15);
    expect($tagged)->toContain(PurgeVerificationAction::class);
});
