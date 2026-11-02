<?php

declare(strict_types=1);

use App\Features\Editions\DTOs\CategoryWeightData;
use App\Features\Editions\Enums\OverallScoringMethod;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Standings\Actions\Engines\ComputeOverallScores;
use App\Features\Standings\DTOs\CategoryScoreData;
use App\Features\Standings\DTOs\ComputeStandingsResult;
use App\Features\Standings\Exceptions\InvalidStandingsInputException;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\WorkedExamples;

it('gives Sports and Academic the same influence whatever their point scales in example H', function (): void {
    $result = Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage(WorkedExamples::weights(2500, 2500, 2500, 2500)));

    expect($result->method)->toBe(OverallScoringMethod::Percentage);
    expect(Scene::order($result))->toBe(['CEAS', 'BC', 'CEAT', 'SHS', 'CHS']);
    expect(Scene::scores($result))->toBe(['CEAS' => 5000, 'BC' => 4375, 'CEAT' => 4000, 'SHS' => 3375, 'CHS' => 0]);
    expect(Scene::ranks($result))->toBe(['CEAS' => 1, 'BC' => 2, 'CEAT' => 3, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe([]);
});

it('keeps accumulated points for the same results in example H', function (): void {
    $result = Scene::compute(WorkedExamples::exampleH());

    expect($result->method)->toBe(OverallScoringMethod::Accumulated);
    expect(Scene::order($result))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);
    expect(Scene::totals($result))->toBe(['BC' => 554000, 'CEAT' => 500000, 'CEAS' => 328000, 'SHS' => 138000, 'CHS' => 0]);
    expect(Scene::scores($result))->toBe(['BC' => null, 'CEAT' => null, 'CEAS' => null, 'SHS' => null, 'CHS' => null]);
    expect(Scene::row($result, 'BC')->categoryScores)->toBe([]);
});

it('breaks the overall score down by category in example H', function (): void {
    $result = Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage(WorkedExamples::weights(2500, 2500, 2500, 2500)));

    $breakdown = array_map(
        static fn (CategoryScoreData $score): array => [$score->categoryName, $score->weightHundredths, $score->pointsTenths, $score->scoreHundredths, $score->contributionHundredths],
        Scene::row($result, 'BC')->categoryScores,
    );

    expect($breakdown)->toBe([
        ['Sports', 2500, 500000, 10000, 2500],
        ['Academic', 2500, 50000, 2500, 625],
        ['Socio-Cultural', 2500, 4000, 5000, 1250],
        ['Hiyas', 2500, 0, 0, 0],
    ]);
    expect(Scene::row($result, 'BC')->totalPointsTenths)->toBe(554000);
});

it('gives every department that leads a category the full weight of it', function (): void {
    $result = Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage(WorkedExamples::weights(2500, 2500, 2500, 2500)));

    $socioCultural = static fn (string $code): int => Scene::row($result, $code)->categoryScores[2]->contributionHundredths;

    expect($socioCultural('CEAS'))->toBe(2500);
    expect($socioCultural('SHS'))->toBe(2500);
    expect($socioCultural('BC'))->toBe(1250);
});

it('applies uneven weights and reports an exact tie in example I', function (): void {
    $result = Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage(WorkedExamples::weights(4000, 3000, 2000, 1000)));

    expect(Scene::scores($result))->toBe(['BC' => 5750, 'CEAS' => 5400, 'CEAT' => 5400, 'SHS' => 3250, 'CHS' => 0]);
    expect(Scene::ranks($result))->toBe(['BC' => 1, 'CEAS' => 2, 'CEAT' => 2, 'SHS' => 4, 'CHS' => 5]);
    expect(Scene::tied($result))->toBe(['CEAS', 'CEAT']);
});

it('separates an overall tie with the tie-break rules', function (): void {
    $result = Scene::compute(
        WorkedExamples::exampleH(),
        Scene::rules(TieRuleType::TotalPoints, [TieRuleType::CategoryPoints, WorkedExamples::SPORTS]),
        scoring: Scene::percentage(WorkedExamples::weights(4000, 3000, 2000, 1000)),
    );

    expect(Scene::order($result))->toBe(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS']);
    expect(Scene::tied($result))->toBe([]);
});

it('scores nothing for a weighted category without results and ties everyone at zero before any result', function (): void {
    $result = Scene::compute([], scoring: Scene::percentage(WorkedExamples::weights(2500, 2500, 2500, 2500)));

    expect(Scene::scores($result))->toBe(['BC' => 0, 'CEAS' => 0, 'CEAT' => 0, 'CHS' => 0, 'SHS' => 0]);
    expect(Scene::tied($result))->toBe(['BC', 'CEAS', 'CEAT', 'CHS', 'SHS']);
});

it('refuses a counted event whose category has no weight', function (): void {
    expect(fn (): ComputeStandingsResult => Scene::compute(WorkedExamples::exampleH(), scoring: Scene::percentage([
        WorkedExamples::SPORTS => ['Sports', 5000],
        WorkedExamples::ACADEMIC => ['Academic', 5000],
    ])))->toThrow(InvalidStandingsInputException::class, 'category 3');
});

it('rounds each contribution half up in integer hundredths of a percent', function (): void {
    $scores = (new ComputeOverallScores)->execute(
        [Scene::BC => [1 => 8], Scene::CEAT => [1 => 1], Scene::CEAS => [1 => 3]],
        [new CategoryWeightData(1, 'Sports', 2500), new CategoryWeightData(2, 'Academic', 7500)],
    );

    expect($scores[Scene::BC]->scoreHundredths)->toBe(2500);
    expect($scores[Scene::CEAT]->scoreHundredths)->toBe(313);
    expect($scores[Scene::CEAS]->scoreHundredths)->toBe(938);
    expect($scores[Scene::CEAT]->categories[0]->scoreHundredths)->toBe(1250);
    expect($scores[Scene::CEAT]->categories[1]->contributionHundredths)->toBe(0);
});

it('gives the same scores whatever order the weights and departments arrive in', function (): void {
    $weights = [new CategoryWeightData(1, 'Sports', 4000), new CategoryWeightData(2, 'Academic', 3500), new CategoryWeightData(3, 'Hiyas', 2500)];
    $tenths = [Scene::BC => [1 => 70, 2 => 10], Scene::CEAT => [1 => 30, 3 => 90], Scene::CEAS => [2 => 40, 3 => 15]];
    $engine = new ComputeOverallScores;

    $forward = $engine->execute($tenths, $weights);
    $backward = $engine->execute(array_reverse($tenths, true), array_reverse($weights));

    foreach ($forward as $departmentId => $score) {
        expect($backward[$departmentId])->toEqual($score);
    }
});
