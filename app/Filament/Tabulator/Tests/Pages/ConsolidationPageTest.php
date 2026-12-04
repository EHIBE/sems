<?php

declare(strict_types=1);

use App\Features\Audit\Models\AuditLogEntry;
use App\Features\Judging\Tests\Support\JudgingFlow;
use App\Features\Judging\Tests\Support\JudgingPageUsers;
use App\Features\Judging\Tests\Support\JudgingWorld;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Filament\Components\Queries\ConsolidationBoard;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

it('shows every scored event with each team place and points, the category totals and the overall standing', function (): void {
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(ConsolidationPage::class)
        ->assertOk()
        ->assertSee(['Consolidation board', 'Basketball', 'Volleyball', 'Chess', 'Sports total', 'Academics total', 'Overall standing'])
        ->assertSee(['BC', 'CEAT', 'CEAS', 'SHS', 'CHS'])
        ->assertSee(['1st, 10.0', '2nd, 8.0', '2nd, 7.0', '1st, 18.0', '2nd, 17.0']);
});

it('adds the submitted results in the projected view only', function (): void {
    $world = StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    $official = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official);
    $projected = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Projected);
    $chess = 'event_'.StandingsWorld::CHESS;

    expect($official['rows'][$chess]['team_'.Scene::BC])->toBe('-');
    expect($projected['rows'][$chess]['team_'.Scene::BC])->toBe('1st, 10.0');
    expect($projected['rows'][$chess]['team_'.Scene::CHS])->toBe('Forfeit, 0.0');

    Livewire::test(ConsolidationPage::class)
        ->set('activeTab', StandingView::Projected->value)
        ->assertSee('Includes unverified results');
});

it('orders the team columns by the overall standing', function (): void {
    $world = StandingsWorld::forPages();

    $teams = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official)['teams'];

    expect(array_values($teams))->toBe(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS']);
});

it('shows the judging progress of a judged event and each judge total, with missing scores never counted', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::scoreAndLock($scene, $scene->seat(0), $scene->roundId(), [9000, 8500, 7000]);
    JudgingFlow::save($scene->seat(1), $scene->roundId(), [$scene->scoresPerEntry([6000, 6000, 6000])[0]]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(ConsolidationPage::class)
        ->assertSee('1 of 3 judges locked')
        ->mountAction(TestAction::make('judgeTotals')->table('event_'.$scene->eventId))
        ->assertMountedActionModalSee([
            'HYS-J01 - Locked (revision 1)',
            'Total: 90 of 100',
            'Total: scores missing',
        ]);
});

it('says when a judged final ranking waits for COA', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));

    Livewire::test(ConsolidationPage::class)->assertSee('Submitted');
});

it('serves the board to the tabulator panel only', function (string $url, string $role, int $status): void {
    JudgingWorld::scene();
    actingAs(JudgingPageUsers::with($role));

    get($url)->assertStatus($status);
})->with([
    'tabulator' => ['/tabulator/consolidation', 'tabulator', 200],
    'organizer' => ['/tabulator/consolidation', 'organizer', 403],
    'publication' => ['/tabulator/consolidation', 'publication', 403],
    'volunteer' => ['/tabulator/consolidation', 'volunteer', 403],
]);

it('reads many judged events with the same number of queries as one', function (): void {
    $first = JudgingWorld::scene(judges: 1, handlePrefix: 'AAA');
    resolve(ConsolidationBoard::class)->of($first->editionId, StandingView::Official);
    $one = QueryCounter::during(static fn (): array => resolve(ConsolidationBoard::class)->of($first->editionId, StandingView::Official));

    foreach (range(1, 6) as $number) {
        JudgingWorld::scene(judges: 1, editionId: $first->editionId, handlePrefix: 'B'.$number.'X');
    }

    $seven = QueryCounter::during(static fn (): array => resolve(ConsolidationBoard::class)->of($first->editionId, StandingView::Official));

    expect($seven)->toBe($one);
});

it('shows every entry of a college in one event and counts them all in the category total', function (): void {
    $world = StandingsWorld::standard();
    $world->scoredEvent(StandingsWorld::FUTSAL, 'Futsal', secondEntryTeamIds: [Scene::BC]);

    $bc = Scene::entryId(StandingsWorld::FUTSAL, Scene::BC);
    $world->approveEntries(StandingsWorld::FUTSAL, [
        new ResultEntryData($bc, EntryStatus::Competing, 1, null),
        new ResultEntryData(Scene::entryId(StandingsWorld::FUTSAL, Scene::CEAT), EntryStatus::Competing, 2, null),
        new ResultEntryData($bc + StandingsWorld::SECOND_ENTRY, EntryStatus::Competing, 3, null),
    ]);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with(Role::Tabulator));

    $board = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official);

    expect($board['rows']['event_'.StandingsWorld::FUTSAL]['team_'.Scene::BC])->toBe('1st, 10.0; 3rd, 6.0');
});

it('prints the result sheet of an event from its row and audits the export, and offers none on the overall row', function (): void {
    $scene = JudgingWorld::scene();
    JudgingFlow::everyoneLocks($scene, $scene->roundId(), [9000, 8000, 7000]);
    actingAs(JudgingPageUsers::with('tabulator'));
    $print = TestAction::make('printResultSheet');

    $component = Livewire::test(ConsolidationPage::class)
        ->assertActionHidden($print->table('overall'))
        ->callAction($print->table('event_'.$scene->eventId), ['format' => 'json']);

    $name = data_get($component->__get('effects'), 'download.name');
    $content = data_get($component->__get('effects'), 'download.content');
    $decoded = is_string($content) ? json_decode((string) base64_decode($content, true), true) : null;

    expect($name)->toBeString()->toEndWith('.json')
        ->and(data_get($decoded, 'report'))->toBe('Result sheet')
        ->and(data_get($decoded, 'rows', []))->not->toBe([])
        ->and(AuditLogEntry::query()->where('action', 'report.exported')->count())->toBe(1);
});
