<?php

declare(strict_types=1);

use App\Features\Standings\Support\StandingsInputLoader;
use App\Features\Submissions\Tests\Support\QueryCounter;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\TeamFactory;

it('loads the facts of many scored events with the same number of queries as one', function (): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;
    $teamIds = [TeamFactory::new()->createOne()->id, TeamFactory::new()->createOne()->id];
    $addEvent = static function () use ($editionId, $teamIds): void {
        $eventId = EventFactory::new()->forEdition($editionId)->createOne()->id;

        foreach ($teamIds as $position => $teamId) {
            EventEntryFactory::new()->forEvent($eventId)->forTeam($teamId)->createOne();
            PointsTableRowFactory::new()->forEvent($eventId)->ranked($position + 1, '5.0')->createOne();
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
    expect($ten)->toBe($one);
    expect($ten)->toBeLessThanOrEqual(9);
});
