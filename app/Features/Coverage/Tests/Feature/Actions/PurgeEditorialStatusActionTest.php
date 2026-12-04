<?php

declare(strict_types=1);

use App\Features\Coverage\Actions\PurgeEditorialStatusAction;
use App\Features\Coverage\Tests\Support\CoverageWorld;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Database\Factories\CoverageAssignmentFactory;
use Database\Factories\EditionFactory;
use Database\Factories\PublicationStaffFactory;
use Database\Factories\RoundEditorialStatusFactory;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\DB;

it('resets the editorial status of every round of the edition and keeps its staff, coverage and other editions', function (): void {
    $editionId = CoverageWorld::edition();
    $roundId = CoverageWorld::round($editionId);
    $otherRoundId = CoverageWorld::round(EditionFactory::new()->createOne()->id);
    $staff = PublicationStaffFactory::new()->forEdition($editionId)->writer()->createOne();
    CoverageAssignmentFactory::new()->forRound($roundId)->forStaff($staff->id)->createOne();
    RoundEditorialStatusFactory::new()->forRound($roundId)->posted()->createOne();
    RoundEditorialStatusFactory::new()->forRound($otherRoundId)->posted()->createOne();

    resolve(PurgeEditorialStatusAction::class)->execute($editionId);

    expect(DB::table('round_editorial_statuses')->pluck('round_id')->all())->toBe([$otherRoundId])
        ->and(DB::table('coverage_assignments')->count())->toBe(1)
        ->and(DB::table('publication_staff')->count())->toBe(1);
});

it('is registered as a rehearsal purger that runs at position 21', function (): void {
    $classes = [];

    foreach (Container::getInstance()->tagged(RehearsalPurger::class) as $purger) {
        if (is_object($purger)) {
            $classes[] = $purger::class;
        }
    }

    $attributes = new ReflectionClass(PurgeEditorialStatusAction::class)->getAttributes(PurgeOrder::class);

    expect($classes)->toContain(PurgeEditorialStatusAction::class)
        ->and($attributes)->toHaveCount(1)
        ->and($attributes[0]->newInstance()->position)->toBe(21);
});
