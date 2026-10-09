<?php

declare(strict_types=1);

use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Actions\Engines\ComputeEventPoints;
use App\Features\Scoring\Actions\Engines\ValidateRanking;
use App\Features\Scoring\DTOs\EntryPointsData;
use App\Features\Scoring\DTOs\EntryResultData;
use App\Features\Scoring\DTOs\ValidateRankingInput;
use App\Features\Scoring\Enums\Medal;
use App\Features\Scoring\Tests\Support\Ranking;
use App\Features\Scoring\Tests\Support\RankingOracle;
use App\Features\Scoring\Tests\Support\RankingScenarios;
use App\Features\Scoring\Tests\Support\SeededRandom;

dataset('scoring seeds', range(1, 25));

dataset('scoring property policy pairs', fn (): array => Ranking::policyPairs());

dataset('scoring forfeit policies', [
    'close_gap' => ForfeitPolicy::CloseGap,
    'keep_rank' => ForfeitPolicy::KeepRank,
]);

it('accepts every generated ranking as valid under the forfeit policy it was generated for', function (int $seed): void {
    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $violations = new ValidateRanking()->execute(new ValidateRankingInput($scenario->entries, $scenario->validUnder));

        expect($violations)->toBe([]);
    }
})->with('scoring seeds');

it('agrees with an independent oracle on ranks and points for generated rankings', function (int $seed, TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $result = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));
        $actual = [];

        foreach ($result->entries as $entry) {
            $actual[$entry->entryId] = [$entry->displayedRank, $entry->pointsTenths];
        }

        ksort($actual);

        $expected = RankingOracle::expected($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit);

        ksort($expected);

        expect($actual)->toBe($expected);
    }
})->with('scoring seeds')->with('scoring property policy pairs');

it('is deterministic and independent of the order of the input entries', function (int $seed, TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;
    $random = new SeededRandom($seed + 1000);

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $first = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));
        $again = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));
        $shuffled = $engine->execute(Ranking::input($random->shuffled($scenario->entries), $scenario->tenthsByRank, $tie, $forfeit));

        expect($again)->toEqual($first)
            ->and($shuffled)->toEqual($first);
    }
})->with('scoring seeds')->with('scoring property policy pairs');

it('lists competing entries by rank then id, then the others by id, with the medal of the displayed rank', function (int $seed, TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $result = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));
        $competing = array_values(array_filter($result->entries, fn (EntryPointsData $entry): bool => $entry->displayedRank !== null));
        $others = array_values(array_filter($result->entries, fn (EntryPointsData $entry): bool => $entry->displayedRank === null));
        $sortedCompeting = $competing;

        usort($sortedCompeting, fn (EntryPointsData $left, EntryPointsData $right): int => [$left->displayedRank, $left->entryId] <=> [$right->displayedRank, $right->entryId]);

        $sortedOthers = $others;

        usort($sortedOthers, fn (EntryPointsData $left, EntryPointsData $right): int => $left->entryId <=> $right->entryId);

        expect($competing)->toEqual($sortedCompeting)
            ->and($others)->toEqual($sortedOthers)
            ->and(array_merge($competing, $others))->toEqual($result->entries);

        foreach ($competing as $entry) {
            expect($entry->medal)->toBe(Medal::forRank($entry->displayedRank ?? 0));
        }
    }
})->with('scoring seeds')->with('scoring property policy pairs');

it('gives entries that are out of the competition no rank, no points and no medal', function (int $seed, TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $result = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));

        foreach ($result->entries as $entry) {
            if ($entry->status->isCompeting()) {
                continue;
            }

            expect($entry->displayedRank)->toBeNull();
            expect($entry->pointsTenths)->toBe(0);
            expect($entry->medal)->toBeNull();
        }

        expect(count($result->entries))->toBe(count($scenario->entries));
    }
})->with('scoring seeds')->with('scoring property policy pairs');

it('never pays a better placed entry less than a worse placed one', function (int $seed, TiePolicy $tie, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $result = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, $tie, $forfeit));
        $previous = PHP_INT_MAX;

        foreach ($result->entries as $entry) {
            if ($entry->displayedRank === null) {
                continue;
            }

            expect($entry->pointsTenths)->toBeLessThanOrEqual($previous)
                ->and($entry->pointsTenths)->toBeGreaterThanOrEqual(0);

            $previous = $entry->pointsTenths;
        }
    }
})->with('scoring seeds')->with('scoring property policy pairs');

it('conserves the points of the tied places exactly when the mean is a multiple of a tenth and within the rounding bound otherwise', function (int $seed, ForfeitPolicy $forfeit): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $result = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, TiePolicy::Average, $forfeit));
        $groups = [];

        foreach ($result->entries as $entry) {
            if ($entry->displayedRank !== null) {
                $groups[$entry->displayedRank][] = $entry->pointsTenths;
            }
        }

        foreach ($groups as $rank => $awarded) {
            $size = count($awarded);
            $configured = 0;

            for ($place = $rank; $place < $rank + $size; $place++) {
                $configured += $scenario->tenthsByRank[$place] ?? 0;
            }

            expect(count(array_unique($awarded)))->toBe(1);

            $deviation = abs(array_sum($awarded) - $configured);

            if ($configured % $size === 0) {
                expect($deviation)->toBe(0);

                continue;
            }

            expect($deviation * 2)->toBeLessThanOrEqual($size);
        }
    }
})->with('scoring seeds')->with('scoring forfeit policies');

it('renumbers competing ranks without gaps under close_gap and keeps the entered ranks under keep_rank', function (int $seed): void {
    $engine = new ComputeEventPoints;

    foreach (RankingScenarios::forSeed($seed) as $scenario) {
        $closed = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, TiePolicy::Average, ForfeitPolicy::CloseGap));
        $kept = $engine->execute(Ranking::input($scenario->entries, $scenario->tenthsByRank, TiePolicy::Average, ForfeitPolicy::KeepRank));
        $closedAsInput = array_map(fn (EntryPointsData $entry): EntryResultData => new EntryResultData($entry->entryId, $entry->status, $entry->displayedRank), $closed->entries);
        $entered = [];

        foreach ($scenario->entries as $entry) {
            $entered[$entry->entryId] = $entry->rank;
        }

        expect(new ValidateRanking()->execute(new ValidateRankingInput($closedAsInput, ForfeitPolicy::CloseGap)))->toBe([]);

        foreach ($kept->entries as $entry) {
            expect($entry->displayedRank)->toBe($entered[$entry->entryId]);
        }
    }
})->with('scoring seeds');
