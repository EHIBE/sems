<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecordDeductionAction;
use App\Features\Standings\Actions\StartDeliberationAction;
use App\Features\Standings\DTOs\DeductionData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Features\Standings\Models\Deliberation;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Tabulator\Widgets\DeliberationWidget;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

it('shows a not started deliberation with the first reason it cannot start yet', function (): void {
    $world = StandingsWorld::forDeliberation();
    $world->events->lock(StandingsWorld::CHESS, null);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(DeliberationWidget::class)
        ->assertOk()
        ->assertSee('Final deliberation: Not started')
        ->assertSee('Not yet possible: Chess is not locked.')
        ->assertActionVisible(TestAction::make('startDeliberation')->schemaComponent('deliberation', 'status'))
        ->assertActionDisabled(TestAction::make('startDeliberation')->schemaComponent('deliberation', 'status'))
        ->assertActionHidden(TestAction::make('finalizeDeliberation')->schemaComponent('deliberation', 'status'));
});

it('starts the deliberation from the dashboard and then offers finalize', function (): void {
    StandingsWorld::forDeliberation();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(DeliberationWidget::class)
        ->callAction(TestAction::make('startDeliberation')->schemaComponent('deliberation', 'status'))
        ->assertNotified('Final deliberation started')
        ->assertSee('Final deliberation: In deliberation')
        ->assertActionHidden(TestAction::make('startDeliberation')->schemaComponent('deliberation', 'status'))
        ->assertActionVisible(TestAction::make('finalizeDeliberation')->schemaComponent('deliberation', 'status'));

    expect(Deliberation::query()->sole()->status)->toBe(DeliberationStatus::InDeliberation);
});

it('finalizes from the dashboard with a note and shows who finalized and that every control is gone', function (): void {
    $world = StandingsWorld::forDeliberation();
    $tabulator = Users::with(Role::Tabulator);
    resolve(StartDeliberationAction::class)->execute($tabulator->toActorData(), $world->editionId);
    resolve(RecordDeductionAction::class)->execute($tabulator->toActorData(), new DeductionData($world->editionId, StandingsWorld::BASKETBALL, Scene::BC, 30, '<b>No formal shoes</b> at the debate'));
    actingAs($tabulator);

    $finalize = TestAction::make('finalizeDeliberation')->schemaComponent('deliberation', 'status');
    $modal = Livewire::test(DeliberationWidget::class)->mountAction($finalize);
    $modal->assertMountedActionModalSee('BC, Basketball: less 3.0. <b>No formal shoes</b> at the debate');
    $modal->assertMountedActionModalDontSee('<b>No formal shoes</b>', false);

    Livewire::test(DeliberationWidget::class)
        ->callAction($finalize, ['note' => 'Too short.'])
        ->assertHasActionErrors(['note' => 'min']);

    Livewire::test(DeliberationWidget::class)
        ->callAction($finalize, ['note' => 'Agreed by every COA officer present.'])
        ->assertNotified('Final deliberation finalized')
        ->assertSee('Final deliberation: Finalized')
        ->assertSee('Finalized by '.$tabulator->toActorData()->name)
        ->assertActionHidden(TestAction::make('startDeliberation')->schemaComponent('deliberation', 'status'))
        ->assertActionHidden($finalize);
});

it('is shown to the tabulator only', function (Role $role, bool $visible): void {
    StandingsWorld::forDeliberation();
    actingAs(Users::with($role));

    expect(DeliberationWidget::canView())->toBe($visible);
})->with([
    'tabulator' => [Role::Tabulator, true],
    'organizer' => [Role::Organizer, false],
    'publication' => [Role::Publication, false],
    'admin' => [Role::Admin, false],
    'super admin' => [Role::SuperAdmin, false],
]);

it('refuses to mount for a role that cannot deliberate', function (): void {
    StandingsWorld::forDeliberation();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(DeliberationWidget::class)->assertForbidden();
});

it('says when there is no edition to deliberate on', function (): void {
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(DeliberationWidget::class)
        ->assertOk()
        ->assertSee('There is no active or selected edition.');
});
