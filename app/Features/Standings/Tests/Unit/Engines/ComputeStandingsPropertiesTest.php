<?php

declare(strict_types=1);

use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\Support\StandingsInputHasher;
use App\Features\Standings\Tests\Support\RandomScene;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\Shuffle;
use App\Features\Standings\Tests\Support\StandingsOracle;

dataset('standings seeds', range(1, 40));

it('agrees with an independent oracle on totals, medals, ranks and tie flags for generated inputs', function (int $seed): void {
    $input = RandomScene::input($seed);

    $result = Scene::engine()->execute($input);

    expect(StandingsOracle::violations($input, $result))->toBe([]);
})->with('standings seeds');

it('does not change when the order of the input changes', function (int $seed): void {
    $input = RandomScene::input($seed);
    $baseline = Scene::engine()->execute($input);

    foreach ([1, 2, 3] as $round) {
        $shuffled = new Shuffle($seed * 100 + $round);

        expect(Scene::engine()->execute($shuffled->input($input)))->toEqual($baseline);
    }
})->with('standings seeds');

it('gives the same rows and the same inputs hash when computed twice', function (int $seed): void {
    $input = RandomScene::input($seed);
    $hasher = new StandingsInputHasher;

    expect(Scene::engine()->execute($input))->toEqual(Scene::engine()->execute($input));
    expect($hasher->hash($input))->toBe($hasher->hash($input));
    expect($hasher->hash(new Shuffle($seed)->input($input)))->toBe($hasher->hash($input));
})->with('standings seeds');

it('hands out exactly the points the event engine awards, never more or less', function (int $seed): void {
    $input = RandomScene::input($seed);

    $result = Scene::engine()->execute($input);

    expect(array_sum(array_map(static fn (StandingRowData $row): int => $row->totalPointsTenths, $result->rows)))->toBe(StandingsOracle::awardedTenths($input));
})->with('standings seeds');

it('never lets a department that has more points rank below one that has fewer', function (int $seed): void {
    $result = Scene::engine()->execute(RandomScene::input($seed));

    foreach ($result->rows as $row) {
        foreach ($result->rows as $other) {
            if ($row->totalPointsTenths > $other->totalPointsTenths) {
                expect($row->rank)->toBeLessThan($other->rank);
            }
        }
    }
})->with('standings seeds');
