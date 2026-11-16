<?php

declare(strict_types=1);

use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\StandingsInputLoader;
use App\Features\Submissions\Tests\Support\QueryCounter;
use Database\Factories\AdditionFactory;
use Database\Factories\DeductionFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\TeamFactory;

it('loads the facts of many scored events, deductions and additions with the same number of queries as one', function (): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;
    $deliberation = DeliberationFactory::new()->forEdition($editionId)->createOne();
    $teamIds = [TeamFactory::new()->createOne()->id, TeamFactory::new()->createOne()->id];
    $addEvent = static function () use ($editionId, $teamIds, $deliberation): void {
        $eventId = EventFactory::new()->forEdition($editionId)->createOne()->id;

        foreach ($teamIds as $position => $teamId) {
            EventEntryFactory::new()->forEvent($eventId)->forTeam($teamId)->createOne();
            PointsTableRowFactory::new()->forEvent($eventId)->ranked($position + 1, '5.0')->createOne();
            DeductionFactory::new()->in($deliberation, $eventId, $teamId)->tenths(5)->count(5)->create();
            AdditionFactory::new()->forTeam($editionId, $teamId)->createOne(['title' => 'Best Speaker '.$eventId]);
        }
    };

    $addEvent();
    $one = QueryCounter::during(static fn () => resolve(StandingsInputLoader::class)->facts($editionId));

    foreach (range(1, 9) as $ignored) {
        $addEvent();
    }

    $facts = resolve(StandingsInputLoader::class)->facts($editionId);
    $ten = QueryCounter::during(static fn () => resolve(StandingsInputLoader::class)->facts($editionId));

    expect($facts->events)->toHaveCount(10);
    expect($facts->teams)->toHaveCount(2);
    expect($facts->deductions)->toHaveCount(100);
    expect($facts->additions)->toHaveCount(20);
    expect($ten)->toBe($one);
    expect($ten)->toBeLessThanOrEqual(12);
});

it('applies deductions to the projected view while in deliberation and to every view once finalized', function (DeliberationStatus $status, array $expected): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;
    $eventId = EventFactory::new()->forEdition($editionId)->createOne()->id;
    $teamId = TeamFactory::new()->createOne()->id;
    $deliberation = DeliberationFactory::new()->forEdition($editionId)->createOne();
    DeductionFactory::new()->in($deliberation, $eventId, $teamId)->createOne();
    DeductionFactory::new()->in($deliberation, $eventId, $teamId)->createOne(['removed_at' => '2026-03-28 02:00:00', 'removal_reason' => 'Recorded twice by mistake.']);

    if ($status === DeliberationStatus::Finalized) {
        $deliberation->update(['status' => DeliberationStatus::Finalized]);
    }

    $loader = resolve(StandingsInputLoader::class);
    $facts = $loader->facts($editionId);
    $counts = [];

    foreach (StandingView::cases() as $view) {
        $counts[$view->value] = count($loader->input($facts, $view)->deductions);
    }

    expect($counts)->toBe($expected);
})->with([
    'in deliberation' => [DeliberationStatus::InDeliberation, ['official' => 0, 'projected' => 1, 'released' => 0]],
    'finalized' => [DeliberationStatus::Finalized, ['official' => 1, 'projected' => 1, 'released' => 1]],
]);

it('applies no deduction before a deliberation starts', function (): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;

    $facts = resolve(StandingsInputLoader::class)->facts($editionId);

    expect($facts->deliberation)->toBe(DeliberationStatus::NotStarted)
        ->and($facts->deductions)->toBe([]);
});
