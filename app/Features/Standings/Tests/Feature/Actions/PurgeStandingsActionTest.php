<?php

declare(strict_types=1);

use App\Features\Standings\Actions\PurgeStandingsAction;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Models\TieDecision;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;
use Database\Factories\TieDecisionFactory;

it('deletes the snapshots and the tie decisions of the edition and nothing else', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    StandingSnapshotFactory::new()->forEdition($rehearsal->id)->count(3)->create();
    TieDecisionFactory::new()->forEdition($rehearsal->id)->count(2)->create();
    StandingSnapshotFactory::new()->forEdition($real->id)->createOne();
    TieDecisionFactory::new()->forEdition($real->id)->createOne();

    app(PurgeStandingsAction::class)->execute($rehearsal->id);

    expect(StandingSnapshot::query()->where('edition_id', $rehearsal->id)->count())->toBe(0);
    expect(TieDecision::query()->where('edition_id', $rehearsal->id)->count())->toBe(0);
    expect(StandingSnapshot::query()->where('edition_id', $real->id)->count())->toBe(1);
    expect(TieDecision::query()->where('edition_id', $real->id)->count())->toBe(1);
});

it('does nothing for an edition without standings', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();

    app(PurgeStandingsAction::class)->execute($rehearsal->id);

    expect(StandingSnapshot::query()->count())->toBe(0);
});

it('is one of the purgers the rehearsal reset runs, after the pointers into result versions are cleared', function (): void {
    $purgers = [];

    foreach (app()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $purgers[] = $purger::class;
        }
    }

    $attributes = new ReflectionClass(PurgeStandingsAction::class)->getAttributes(PurgeOrder::class);

    expect($purgers)->toContain(PurgeStandingsAction::class);
    expect($attributes)->toHaveCount(1);
    expect($attributes[0]->newInstance()->position)->toBe(30);
    expect(new PurgeStandingsAction)->toBeInstanceOf(RehearsalPurger::class);
});
