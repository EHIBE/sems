<?php

declare(strict_types=1);

use App\Features\Reporting\Actions\ExportReportAction;
use App\Features\Reporting\Enums\ReportFormat;
use App\Features\Reporting\Enums\ReportKind;
use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Features\Standings\Actions\AssignAwardWinnerAction;
use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecordAdditionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\DTOs\AdditionData;
use App\Features\Standings\DTOs\AwardWinnerData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\InvalidAdditionException;
use App\Features\Standings\Models\Addition;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Queries\ConsolidationBoard;
use App\Filament\Components\Support\TableReport;
use App\Filament\Tabulator\Pages\AdditionsPage;
use App\Filament\Tabulator\Pages\StandingsPage;
use App\Shared\Authorization\Role;
use Database\Factories\AdditionFactory;
use Database\Factories\AwardFactory;
use Filament\Facades\Filament;
use Filament\Tables\Contracts\HasTable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
    FrozenClock::at('2026-12-14 04:00:00');
});

function additionsWorld(): StandingsWorld
{
    $world = StandingsWorld::forDeliberation();
    actingAs(Users::with(Role::Tabulator));

    return $world;
}

it('opens for a tabulator only', function (Role $role, int $status): void {
    additionsWorld();
    actingAs(Users::with($role));

    get(AdditionsPage::getUrl(panel: 'tabulator'))->assertStatus($status);
})->with([
    'tabulator' => [Role::Tabulator, 200],
    'organizer' => [Role::Organizer, 403],
    'publication' => [Role::Publication, 403],
    'admin' => [Role::Admin, 403],
]);

it('shows the empty state before any addition', function (): void {
    additionsWorld();

    Livewire::test(AdditionsPage::class)
        ->assertSee('No additions yet')
        ->assertActionVisible('recordAddition')
        ->assertActionVisible('recordRanking');
});

it('records an addition and shows it in the table at once, and on the board and in the standings breakdown once finalized', function (): void {
    $world = additionsWorld();

    Livewire::test(AdditionsPage::class)
        ->callAction('recordAddition', ['title' => 'Best Debater', 'team_id' => Scene::SHS, 'points' => '7.5', 'awarded_on' => '2026-12-13', 'event_id' => StandingsWorld::CHESS, 'place' => null, 'note' => 'Championship round'])
        ->assertHasNoActionErrors()
        ->assertNotified('Addition recorded')
        ->assertSee('Best Debater')
        ->assertSee('7.5');

    $addition = Addition::query()->sole();

    expect(resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official)['rows'])->not->toHaveKey('additions');

    $tabulator = Users::actor(Role::Tabulator);
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'COA read every addition aloud and agreed.');

    $rows = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official)['rows'];

    expect($addition->points_tenths)->toBe(75)
        ->and($addition->event_id)->toBe(StandingsWorld::CHESS)
        ->and($rows['additions']['team_'.Scene::SHS])->toBe('7.5')
        ->and($rows['additions']['team_'.Scene::BC])->toBe('-');

    Livewire::test(StandingsPage::class)
        ->assertSee('Additions')
        ->assertSee('7.5');
});

it('refuses a points value with more than one decimal place in the form', function (): void {
    additionsWorld();

    Livewire::test(AdditionsPage::class)
        ->callAction('recordAddition', ['title' => 'Best Debater', 'team_id' => Scene::BC, 'points' => '7.55', 'awarded_on' => '2026-12-13'])
        ->assertHasActionErrors(['points' => 'regex']);

    expect(Addition::query()->count())->toBe(0);
});

it('shows a refused addition as a notification', function (): void {
    additionsWorld();

    Livewire::test(AdditionsPage::class)
        ->callAction('recordAddition', ['title' => 'Best Debater', 'team_id' => Scene::SHS, 'points' => '7.5', 'awarded_on' => '2026-12-13', 'event_id' => StandingsWorld::CHESS, 'place' => null])
        ->assertNotified('Addition recorded')
        ->callAction('recordAddition', ['title' => ' best debater ', 'team_id' => Scene::SHS, 'points' => '7.5', 'awarded_on' => '2026-12-13'])
        ->assertNotified(ProblemNotification::make(InvalidAdditionException::duplicate(Scene::SHS, '2026-12-13')));

    expect(Addition::query()->count())->toBe(1);
});

it('records a tied daily ranking for every team in one modal', function (): void {
    $world = additionsWorld();

    $page = Livewire::test(AdditionsPage::class)->mountAction('recordRanking');
    $page->assertMountedActionModalSee(['BC', 'CEAS', 'CEAT', 'CHS', 'SHS']);
    $page->setActionData([
        'title' => 'War on Waste',
        'awarded_on' => '2026-12-14',
        'rows' => [
            ['team_id' => Scene::BC, 'place' => 1, 'points' => '300'],
            ['team_id' => Scene::CEAT, 'place' => 1, 'points' => '300'],
            ['team_id' => Scene::CEAS, 'place' => 3, 'points' => '200'],
            ['team_id' => Scene::SHS, 'place' => 4, 'points' => '200'],
        ],
    ])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Ranking recorded');

    expect(Addition::query()->where('edition_id', $world->editionId)->orderBy('team_id')->pluck('points_tenths', 'team_id')->all())
        ->toBe([Scene::BC => 3000, Scene::CEAT => 3000, Scene::CEAS => 2000, Scene::SHS => 2000]);
});

it('gives every team the same points without places and keeps a hostile title as text', function (): void {
    $world = additionsWorld();
    $title = '<script>alert("wow")</script>';

    $page = Livewire::test(AdditionsPage::class)->mountAction('recordRanking');
    $page->setActionData(['title' => $title, 'awarded_on' => '2026-12-14', 'same_points' => '200'])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertNotified('Ranking recorded')
        ->assertSee(e($title), false)
        ->assertDontSee($title, false);

    expect(Addition::query()->where('edition_id', $world->editionId)->pluck('place')->unique()->all())->toBe([null])
        ->and(Addition::query()->where('edition_id', $world->editionId)->pluck('points_tenths')->unique()->all())->toBe([2000])
        ->and(Addition::query()->count())->toBe(count(Scene::teams()));
});

it('removes an addition with a reason and keeps it on record', function (): void {
    $world = additionsWorld();
    $addition = AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->on('2026-12-13')->createOne();

    Livewire::test(AdditionsPage::class)
        ->callTableAction('removeAddition', $addition, ['reason' => 'Recorded against the wrong team.'])
        ->assertNotified('Addition removed');

    expect($addition->fresh()?->isActive())->toBeFalse()
        ->and($addition->fresh()?->removal_reason)->toBe('Recorded against the wrong team.');
});

it('renders an html-looking title and note as text', function (): void {
    $world = additionsWorld();
    AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->on('2026-12-13')->createOne(['title' => '<img src=x onerror=alert(1)>', 'note' => '<script>alert(1)</script>']);

    Livewire::test(AdditionsPage::class)
        ->assertSee('<img src=x onerror=alert(1)>')
        ->assertDontSee('<img src=x', false)
        ->assertDontSee('<script>', false);
});

it('shows an award linked addition with its winner, escaped, and without a remove action', function (): void {
    $world = additionsWorld();
    $tabulator = Users::with(Role::Tabulator)->toActorData();
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    $award = AwardFactory::new()->titled('Best Debater')->createOne(['edition_id' => $world->editionId, 'event_id' => StandingsWorld::CHESS]);
    $winner = resolve(AssignAwardWinnerAction::class)->execute($tabulator, new AwardWinnerData($world->editionId, $award->id, Scene::SHS, ['<i>Juan</i> Dela Cruz']));
    $manual = AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->on('2026-12-13')->createOne(['title' => 'War on Waste']);

    Livewire::test(AdditionsPage::class)
        ->assertSee('<i>Juan</i> Dela Cruz')
        ->assertDontSee('<i>Juan', false)
        ->assertTableActionHidden('removeAddition', Addition::query()->findOrFail($winner->addition_id))
        ->assertTableActionVisible('removeAddition', $manual);
});

it('freezes every write control once the final deliberation is finalized', function (): void {
    $world = additionsWorld();
    $tabulator = Users::with(Role::Tabulator)->toActorData();
    $addition = resolve(RecordAdditionAction::class)->execute($tabulator, new AdditionData($world->editionId, Scene::BC, 750, 'Best Speaker', '2026-12-13'));
    resolve(StartDeliberationAction::class)->execute($tabulator, $world->editionId);
    resolve(FinalizeDeliberationAction::class)->execute($tabulator, $world->editionId, 'Agreed by every COA officer present.');

    Livewire::test(AdditionsPage::class)
        ->assertSee('Additions are frozen')
        ->assertActionHidden('recordAddition')
        ->assertActionHidden('recordRanking')
        ->assertTableActionHidden('removeAddition', $addition);
});

it('reads the page with the same number of queries for one and for two hundred additions', function (): void {
    $world = additionsWorld();
    AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->on('2026-12-13')->createOne();

    $one = QueryCounter::during(static fn () => Livewire::test(AdditionsPage::class)->set('tableRecordsPerPage', 100));

    foreach (range(1, 199) as $index) {
        AdditionFactory::new()->forTeam($world->editionId, array_keys(Scene::teams())[$index % 5])->on('2026-12-1'.(2 + $index % 3))->createOne(['title' => 'Award '.$index]);
    }

    $many = QueryCounter::during(static fn () => Livewire::test(AdditionsPage::class)->set('tableRecordsPerPage', 100));

    expect($many)->toBe($one);
});

it('reads the board and the standings page with the same number of queries for one and for two hundred additions', function (): void {
    $world = additionsWorld();
    $tabulator = Users::with(Role::Tabulator)->toActorData();
    resolve(RecordAdditionAction::class)->execute($tabulator, new AdditionData($world->editionId, Scene::BC, 750, 'Best Speaker', '2026-12-13'));
    $read = static fn (): int => QueryCounter::during(static function () use ($world): void {
        resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official);
        Livewire::test(StandingsPage::class);
    });
    $read();
    $one = $read();

    foreach (range(1, 199) as $index) {
        AdditionFactory::new()->forTeam($world->editionId, array_keys(Scene::teams())[$index % 5])->on('2026-12-13')->createOne(['title' => 'Award '.$index]);
    }

    resolve(RecordAdditionAction::class)->execute($tabulator, new AdditionData($world->editionId, Scene::CEAT, 750, 'Best Anchor', '2026-12-13'));

    expect($read())->toBe($one);
});

it('exports the additions as the table shows them with a formula-like title neutralised', function (): void {
    $world = additionsWorld();
    AdditionFactory::new()->forTeam($world->editionId, Scene::BC)->createOne(['title' => '=HYPERLINK("x")']);

    $page = Livewire::test(AdditionsPage::class)->instance();
    $data = TableReport::data($page instanceof HasTable ? $page : throw new LogicException('The additions page has no table.'), ReportKind::Additions, ReportFormat::Csv, sourceEditionId: $world->editionId);
    $rows = ReportFiles::csv(ReportFiles::bytes(resolve(ExportReportAction::class)->execute(Users::actor(Role::Tabulator), $data)));

    expect($data->columns)->toBe(['Day', 'Title', 'Team', 'Event', 'Place', 'Award winner', 'Points', 'Status'])
        ->and($rows[1][1] ?? null)->toBe("'=HYPERLINK(\"x\")")
        ->and($rows[1][6] ?? null)->toBe('75.0');
});
