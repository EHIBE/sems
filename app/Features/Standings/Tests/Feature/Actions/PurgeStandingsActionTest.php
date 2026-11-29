<?php

declare(strict_types=1);

use App\Features\Standings\Actions\PurgeStandingsAction;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardWinner;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Models\TieDecision;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Database\Factories\AdditionFactory;
use Database\Factories\AwardFactory;
use Database\Factories\AwardWinnerFactory;
use Database\Factories\DeductionFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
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

it('deletes the deliberation and the deductions of the edition, finalized or not, and nothing else', function (): void {
    $rehearsal = DeliberationFactory::new()->finalized()->createOne();
    $other = DeliberationFactory::new()->createOne();
    DeductionFactory::new()->count(2)->state(['edition_id' => $rehearsal->edition_id, 'deliberation_id' => $rehearsal->id])->create();
    DeductionFactory::new()->state(['edition_id' => $other->edition_id, 'deliberation_id' => $other->id])->createOne();

    app(PurgeStandingsAction::class)->execute($rehearsal->edition_id);

    expect(Deliberation::query()->pluck('id')->all())->toBe([$other->id])
        ->and(Deduction::query()->pluck('edition_id')->all())->toBe([$other->edition_id]);
});

it('deletes the additions of the edition, active or removed, and nothing else', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $real = EditionFactory::new()->real()->createOne();
    AdditionFactory::new()->state(['edition_id' => $rehearsal->id])->createOne();
    AdditionFactory::new()->state(['edition_id' => $rehearsal->id, 'title' => 'War on Waste', 'removed_at' => '2026-12-14 02:00:00', 'removal_reason' => 'Recorded twice by mistake.'])->createOne();
    $kept = AdditionFactory::new()->state(['edition_id' => $real->id])->createOne();

    app(PurgeStandingsAction::class)->execute($rehearsal->id);

    expect(Addition::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('deletes the award winners and their additions of the edition and keeps its award catalogue', function (): void {
    $rehearsal = EditionFactory::new()->rehearsal()->createOne();
    $deliberation = DeliberationFactory::new()->createOne(['edition_id' => $rehearsal->id]);
    $award = AwardFactory::new()->createOne(['edition_id' => $rehearsal->id, 'event_id' => EventFactory::new()->forEdition($rehearsal->id)->createOne()->id]);
    $addition = AdditionFactory::new()->state(['edition_id' => $rehearsal->id])->createOne();
    AwardWinnerFactory::new()->forAward($award, $deliberation, $addition->team_id)->createOne(['addition_id' => $addition->id]);
    $kept = AwardWinnerFactory::new()->createOne();

    app(PurgeStandingsAction::class)->execute($rehearsal->id);

    expect(AwardWinner::query()->pluck('id')->all())->toBe([$kept->id])
        ->and(Addition::query()->where('edition_id', $rehearsal->id)->count())->toBe(0)
        ->and(Award::query()->whereKey($award->id)->exists())->toBeTrue();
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
