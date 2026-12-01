<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecordAdditionAction;
use App\Features\Standings\Actions\RecordDeductionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Support\TallyPreview;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Authorization\Role;
use Illuminate\Support\Facades\DB;

/**
 * @return array<string, int>
 */
function previewTotals(StandingsData $standings): array
{
    $totals = [];

    foreach ($standings->rows as $row) {
        $totals[$row->teamCode] = $row->totalPointsTenths;
    }

    return $totals;
}

function previewWorld(): StandingsWorld
{
    FrozenClock::at('2026-12-14 04:00:00');
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::actor(Role::Tabulator);

    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(RecordDeductionAction::class)->execute($tabulator, new DeductionData($world->editionId, StandingsWorld::BASKETBALL, Scene::BC, 30, 'No formal shoes during the debate.'));
    resolve(RecordAdditionAction::class)->execute($tabulator, new AdditionData($world->editionId, Scene::CHS, 50, 'War on Waste', '2026-12-14'));

    return $world;
}

it('shows every combination of deductions and additions on the projected view', function (bool $deductions, bool $additions, int $bc, int $chs): void {
    $world = previewWorld();

    $totals = previewTotals(resolve(TallyPreview::class)->of($world->editionId, StandingView::Projected, $deductions, $additions));

    expect($totals['BC'])->toBe($bc)
        ->and($totals['CHS'])->toBe($chs);
})->with([
    'both' => [true, true, 240, 90],
    'deductions only' => [true, false, 240, 40],
    'additions only' => [false, true, 270, 90],
    'neither' => [false, false, 270, 40],
]);

it('gives with both toggles on the same tally as the stored snapshot', function (StandingView $view): void {
    $world = previewWorld();
    $stored = resolve(StandingsQuery::class)->latest($world->editionId, $view);

    expect($stored)->toBeInstanceOf(StandingsData::class)
        ->and(previewTotals(resolve(TallyPreview::class)->of($world->editionId, $view, true, true)))->toBe(previewTotals($stored ?? throw new RuntimeException('No snapshot.')));
})->with([StandingView::Projected, StandingView::Official]);

it('never writes a snapshot and reads in a fixed number of queries', function (): void {
    $world = previewWorld();
    $snapshots = DB::table('standing_snapshots')->count();

    DB::enableQueryLog();
    resolve(TallyPreview::class)->of($world->editionId, StandingView::Projected, false, false);
    $queries = count(DB::getQueryLog());
    DB::disableQueryLog();

    expect(DB::table('standing_snapshots')->count())->toBe($snapshots)
        ->and($queries)->toBeLessThanOrEqual(4);
});
