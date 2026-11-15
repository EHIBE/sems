<?php

declare(strict_types=1);

use App\Features\Standings\Actions\FinalizeDeliberationAction;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Actions\RecordDeductionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Exceptions\InvalidDeductionException;
use App\Features\Standings\Models\Deduction;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Features\Submissions\Tests\Support\QueryCounter;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Queries\ConsolidationBoard;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use App\Shared\Authorization\Actor;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\DeductionFactory;
use Database\Factories\DeliberationFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\TeamFactory;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

/**
 * @return array{StandingsWorld, Authenticatable&Actor}
 */
function boardInDeliberation(): array
{
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::with(Role::Tabulator);
    resolve(StartDeliberationAction::class)->execute($tabulator->toActorData(), $world->editionId);
    actingAs($tabulator);

    return [$world, $tabulator];
}

it('shows the deliberation status on the board with start offered when it has not started', function (): void {
    StandingsWorld::forDeliberation();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(ConsolidationPage::class)
        ->assertSee('Final deliberation: Not started')
        ->assertActionVisible('startDeliberation')
        ->assertActionEnabled('startDeliberation')
        ->assertActionHidden('recordDeduction')
        ->assertActionHidden('finalizeDeliberation');
});

it('records a deduction from the board and shows raw, deduction and adjusted points in the projected view only', function (): void {
    [$world] = boardInDeliberation();

    Livewire::test(ConsolidationPage::class)
        ->callAction('recordDeduction', ['event_id' => StandingsWorld::BASKETBALL, 'team_id' => Scene::BC, 'points' => '2.5', 'reason' => 'Late submission of the music file.'])
        ->assertHasNoActionErrors()
        ->assertNotified('Deduction recorded')
        ->assertSee('1 deduction is pending, not yet official.')
        ->set('activeTab', StandingView::Projected->value)
        ->assertSee(DeliberationPanel::PROJECTED_BAND);

    $board = resolve(ConsolidationBoard::class);
    $projected = $board->of($world->editionId, StandingView::Projected)['rows'];
    $official = $board->of($world->editionId, StandingView::Official)['rows'];
    $cell = 'team_'.Scene::BC;

    expect(Deduction::query()->sole()->points_tenths)->toBe(25)
        ->and($projected['event_'.StandingsWorld::BASKETBALL][$cell])->toBe('1st, 10.0, less 2.5 = 7.5')
        ->and($projected['category_'.StandingsWorld::SPORTS][$cell])->toBe('2nd, 14.5')
        ->and($official['event_'.StandingsWorld::BASKETBALL][$cell])->toBe('1st, 10.0')
        ->and($official['category_'.StandingsWorld::SPORTS][$cell])->toBe('2nd, 17.0');
});

it('refuses a points value with more than one decimal place in the form', function (): void {
    boardInDeliberation();

    Livewire::test(ConsolidationPage::class)
        ->callAction('recordDeduction', ['event_id' => StandingsWorld::BASKETBALL, 'team_id' => Scene::BC, 'points' => '2.55', 'reason' => 'Late submission of the music file.'])
        ->assertHasActionErrors(['points' => 'regex']);

    expect(Deduction::query()->count())->toBe(0);
});

it('shows the refusal of a deduction above the team points as a notification', function (): void {
    boardInDeliberation();

    Livewire::test(ConsolidationPage::class)
        ->callAction('recordDeduction', ['event_id' => StandingsWorld::BASKETBALL, 'team_id' => Scene::CHS, 'points' => '3', 'reason' => 'Late submission of the music file.'])
        ->assertNotified(ProblemNotification::make(InvalidDeductionException::exceedsPoints(20)));

    expect(Deduction::query()->count())->toBe(0);
});

it('removes a deduction from the board and lists the active ones with their reason as text', function (): void {
    [$world, $tabulator] = boardInDeliberation();
    $deduction = resolve(RecordDeductionAction::class)->execute($tabulator->toActorData(), new DeductionData($world->editionId, StandingsWorld::BASKETBALL, Scene::BC, 30, '<img src=x onerror=alert(1)> outfit'));

    $list = Livewire::test(ConsolidationPage::class)->mountAction('viewDeductions');
    $list->assertMountedActionModalSee('BC, Basketball: less 3.0. <img src=x onerror=alert(1)> outfit');
    $list->assertMountedActionModalDontSee('<img src=x', false);

    Livewire::test(ConsolidationPage::class)
        ->callAction('removeDeduction', ['deduction_id' => $deduction->id, 'reason' => 'Recorded against the wrong team.'])
        ->assertNotified('Deduction removed')
        ->assertActionHidden('removeDeduction');

    expect($deduction->fresh()?->isActive())->toBeFalse();
});

it('hides every deduction control once finalized and shows the adjusted official points', function (): void {
    [$world, $tabulator] = boardInDeliberation();
    resolve(RecordDeductionAction::class)->execute($tabulator->toActorData(), new DeductionData($world->editionId, StandingsWorld::BASKETBALL, Scene::BC, 30, 'No formal shoes at the opening.'));
    resolve(FinalizeDeliberationAction::class)->execute($tabulator->toActorData(), $world->editionId, 'Agreed by every COA officer present.');

    Livewire::test(ConsolidationPage::class)
        ->assertSee('Final deliberation: Finalized')
        ->assertActionHidden('startDeliberation')
        ->assertActionHidden('recordDeduction')
        ->assertActionHidden('removeDeduction')
        ->assertActionHidden('finalizeDeliberation')
        ->assertActionVisible('viewDeductions');

    expect(resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Official)['rows']['event_'.StandingsWorld::BASKETBALL]['team_'.Scene::BC])
        ->toBe('1st, 10.0, less 3.0 = 7.0');
});

it('flags a team whose deductions exceed its points after a reopen lowered them', function (): void {
    [$world, $tabulator] = boardInDeliberation();
    resolve(RecordDeductionAction::class)->execute($tabulator->toActorData(), new DeductionData($world->editionId, StandingsWorld::BASKETBALL, Scene::BC, 50, 'Five absences without a letter.'));
    $world->approve(StandingsWorld::BASKETBALL, [Scene::CEAT => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4, Scene::BC => 5], versionNumber: 2, corrected: true);
    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

    $rows = resolve(ConsolidationBoard::class)->of($world->editionId, StandingView::Projected)['rows'];

    expect($rows['event_'.StandingsWorld::BASKETBALL]['team_'.Scene::BC])->toBe('5th, 2.0, less 5.0 = -3.0, deductions exceed points');
});

it('keeps the deduction controls from every role but the tabulator', function (Role $role, bool $allowed): void {
    boardInDeliberation();
    actingAs(Users::with($role));

    expect(DeliberationPanel::allows())->toBe($allowed);
})->with([
    'tabulator' => [Role::Tabulator, true],
    'organizer' => [Role::Organizer, false],
    'publication' => [Role::Publication, false],
    'admin' => [Role::Admin, false],
    'super admin' => [Role::SuperAdmin, false],
    'volunteer' => [Role::Volunteer, false],
]);

it('reads the deliberation of many events and deductions with the same number of queries as one', function (): void {
    $editionId = EditionFactory::new()->real()->active()->createOne()->id;
    $deliberation = DeliberationFactory::new()->forEdition($editionId)->createOne();
    $teamIds = [TeamFactory::new()->createOne()->id, TeamFactory::new()->createOne()->id];
    $addEvent = static function (int $deductions) use ($editionId, $teamIds, $deliberation): void {
        $eventId = EventFactory::new()->forEdition($editionId)->createOne()->id;

        foreach ($teamIds as $teamId) {
            EventEntryFactory::new()->forEvent($eventId)->forTeam($teamId)->createOne();
        }

        DeductionFactory::new()->in($deliberation, $eventId, $teamIds[0])->count($deductions)->create();
    };
    $read = static function () use ($editionId): array {
        $panel = resolve(DeliberationPanel::class);
        $data = $panel->of($editionId);

        return [$panel->summary($data), $panel->lines($data), $panel->options($data), $panel->startBlocker($editionId)];
    };

    $addEvent(1);
    $read();
    $one = QueryCounter::during($read);

    foreach (range(1, 29) as $number) {
        $addEvent($number <= 7 ? 7 : 0);
    }

    $many = QueryCounter::during($read);

    expect(resolve(DeliberationPanel::class)->of($editionId)->deductions)->toHaveCount(50)
        ->and($many)->toBe($one)
        ->and($many)->toBeLessThanOrEqual(17);
});
