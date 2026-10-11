<?php

declare(strict_types=1);

use App\Features\Events\Enums\TiePolicy;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\DTOs\TiedGroupData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Filament\Support\TieDecisionFormData;
use App\Features\Standings\Support\PointsText;
use App\Features\Standings\Support\TiedGroups;
use App\Features\Standings\Tests\Support\Scene;
use Carbon\CarbonImmutable;

it('writes points in tenths as decimal text without a float', function (int $tenths, string $text): void {
    expect(PointsText::fromTenths($tenths))->toBe($text);
})->with([
    'zero' => [0, '0.0'],
    'half a point' => [5, '0.5'],
    'one point' => [10, '1.0'],
    'a rounded third' => [43, '4.3'],
    'a total' => [270, '27.0'],
    'a large total' => [123456, '12345.6'],
    'a correction' => [-15, '-1.5'],
]);

it('finds the groups of departments that share a rank and no rule separates', function (): void {
    $result = Scene::compute([Scene::event(1, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 4], Scene::points(10, 10, 6, 4, 4), tie: TiePolicy::ShareHigher)]);
    $standings = new StandingsData(1, StandingView::Official, CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC'), str_repeat('a', 64), $result->rows, $result->events);

    $groups = (new TiedGroups)->of($standings);

    expect(array_map(static fn (TiedGroupData $group): string => $group->label(), $groups))->toBe(['Rank 1: BC, CEAT', 'Rank 4: SHS, CHS']);
    expect(array_map(static fn (TiedGroupData $group): string => $group->key(), $groups))->toBe(['1,2', '4,5']);
    expect(array_map(static fn (TiedGroupData $group): string => implode(',', $group->departmentIds), $groups))->toBe(['1,2', '4,5']);
    expect($standings->hasTie())->toBeTrue();
});

it('finds no group when nothing is tied', function (): void {
    $result = Scene::compute([Scene::event(1, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5])]);
    $standings = new StandingsData(1, StandingView::Official, CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC'), str_repeat('a', 64), $result->rows, $result->events);

    expect((new TiedGroups)->of($standings))->toBe([]);
    expect($standings->hasTie())->toBeFalse();
});

it('reads whole numbers out of a form value the way the repeater and the select send them', function (mixed $value, string $expectedJson): void {
    expect(json_encode(TieDecisionFormData::integers($value), JSON_THROW_ON_ERROR))->toBe($expectedJson);
})->with([
    'a group key' => ['2,5', '[2,5]'],
    'a repeater state keyed by uuid' => [['a1' => '5', 'b2' => 2, 'c3' => '7'], '[5,2,7]'],
    'junk is dropped' => [['x', '1.5', '-3', '', null, 4], '[4]'],
    'a bare string without digits' => ['abc', '[]'],
    'null' => [null, '[]'],
    'a number' => [5, '[]'],
]);

it('builds the tie decision from the form state and turns a reason that is not text into an empty one', function (): void {
    $data = TieDecisionFormData::from(7, ['group' => '2,5', 'order' => ['k1' => ['department_id' => 5], 'k2' => ['department_id' => '2']], 'reason' => 'COA reviewed the photographed sheets.']);

    expect($data->editionId)->toBe(7);
    expect($data->departmentIds)->toBe([2, 5]);
    expect($data->decidedOrder)->toBe([5, 2]);
    expect($data->reason)->toBe('COA reviewed the photographed sheets.');
    expect(TieDecisionFormData::from(7, ['order' => [5, '2', ['department_id' => 'x'], ['other' => 1], null]])->decidedOrder)->toBe([5, 2]);
    expect(TieDecisionFormData::from(7, ['order' => 'not a list'])->decidedOrder)->toBe([]);
    expect(TieDecisionFormData::from(7, ['reason' => ['not', 'text']])->reason)->toBe('');
    expect(TieDecisionFormData::from(7, [])->departmentIds)->toBe([]);
});
