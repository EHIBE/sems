<?php

declare(strict_types=1);

use App\Features\Standings\Enums\StandingView;
use App\Features\Standings\Models\StandingSnapshot;
use App\Features\Standings\Models\TieDecision;
use App\Features\Standings\Tests\Support\AuditLogReader;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Tabulator\Pages\StandingsPage;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;

beforeEach(function (): void {
    Filament::setCurrentPanel('tabulator');
});

const COA_PAGE_REASON = 'COA compared the photographed score sheets.';

it('offers the tie decision to COA while the official standings hold a tie', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(StandingsPage::class)->assertActionVisible('recordTieDecision');
});

it('hides the tie decision when nothing is tied', function (): void {
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(StandingsPage::class)->assertActionHidden('recordTieDecision');
});

it('records a tie decision from the form, announces it and shows the decided order', function (): void {
    $world = StandingsWorld::tied();
    $tabulator = Users::with(Role::Tabulator);
    actingAs($tabulator);

    Livewire::test(StandingsPage::class)
        ->callAction('recordTieDecision', [
            'group' => '1,2',
            'order' => Scene::orderItems(Scene::CEAT, Scene::BC),
            'reason' => COA_PAGE_REASON,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Tie decision recorded')
        ->assertDontSee('Tied departments');

    $decision = TieDecision::query()->sole();

    expect($decision->edition_id)->toBe($world->editionId);
    expect($decision->department_ids)->toBe([Scene::BC, Scene::CEAT]);
    expect($decision->decided_order)->toBe([Scene::CEAT, Scene::BC]);
    expect($decision->decided_by)->toBe($tabulator->toActorData()->id);
    expect($decision->reason)->toBe(COA_PAGE_REASON);
    expect(AuditLogReader::all('tie.decided'))->toHaveCount(1);
});

it('fills the decided order with the departments of the group chosen', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->mountAction('recordTieDecision');
    $component->set('mountedActions.0.data.group', '1,2');

    /** @var array<string, array<string, int|string>> $order */
    $order = $component->get('mountedActions.0.data.order');

    $departmentIds = [];

    foreach ($order as $item) {
        $departmentIds[] = (int) $item['department_id'];
    }

    expect($departmentIds)->toBe([Scene::BC, Scene::CEAT]);
});

it('asks for the group, the order and a reason of at least ten characters', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->callAction('recordTieDecision', ['group' => null, 'order' => [], 'reason' => null]);
    $component->assertHasActionErrors(['group' => 'required', 'reason' => 'required']);

    $short = Livewire::test(StandingsPage::class);

    $short->callAction('recordTieDecision', ['group' => '1,2', 'order' => Scene::orderItems(Scene::CEAT, Scene::BC), 'reason' => 'too short']);
    $short->assertHasActionErrors(['reason']);

    assertDatabaseCount('tie_decisions', 0);
});

it('offers only the groups that are tied and refuses any other value of the group', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->callAction('recordTieDecision', ['group' => '1,3', 'order' => Scene::orderItems(Scene::CEAS, Scene::BC), 'reason' => COA_PAGE_REASON]);
    $component->assertHasActionErrors(['group']);

    assertDatabaseCount('tie_decisions', 0);
});

it('tells COA when the order does not name each tied department once', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->callAction('recordTieDecision', ['group' => '1,2', 'order' => Scene::orderItems(Scene::BC, Scene::BC), 'reason' => COA_PAGE_REASON]);
    $component->assertNotified('Validation failed');

    assertDatabaseCount('tie_decisions', 0);
});

it('keeps the tie decision away from every role but COA even when the mount call is forged', function (Role $role): void {
    StandingsWorld::tied();
    actingAs(Users::with($role));

    $component = Livewire::test(StandingsPage::class);

    $component->assertActionHidden('recordTieDecision');
    $component->call('mountAction', 'recordTieDecision');
    $component->assertActionNotMounted('recordTieDecision');
    $component->set('mountedActions.0.data', ['group' => '1,2', 'order' => Scene::orderItems(Scene::CEAT, Scene::BC), 'reason' => COA_PAGE_REASON]);
    $component->call('callMountedAction');

    assertDatabaseCount('tie_decisions', 0);
})->with([
    'admin' => Role::Admin,
    'organizer' => Role::Organizer,
    'publication' => Role::Publication,
]);

it('recomputes the standings on request', function (): void {
    $world = StandingsWorld::tied();
    $before = StandingSnapshot::query()->count();
    $world->approve(StandingsWorld::VOLLEYBALL, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->assertActionVisible('recompute');
    $component->callAction('recompute');
    $component->assertNotified('Standings recomputed');

    expect(StandingSnapshot::query()->count())->toBeGreaterThan($before);
    expect(StandingSnapshot::latestFor($world->editionId, StandingView::Projected))->not->toBeNull();
});

it('asks for a confirmation before it recomputes', function (): void {
    $world = StandingsWorld::tied();
    $world->approve(StandingsWorld::VOLLEYBALL, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    $before = StandingSnapshot::query()->count();
    actingAs(Users::with(Role::Tabulator));

    $component = Livewire::test(StandingsPage::class);

    $component->mountAction('recompute');
    $component->assertActionMounted('recompute');

    expect(StandingSnapshot::query()->count())->toBe($before);
});

it('keeps the recompute away from roles that may not recompute even when the mount call is forged', function (): void {
    StandingsWorld::tied();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(StandingsPage::class);

    $component->assertActionHidden('recompute');
    $component->call('mountAction', 'recompute');
    $component->assertActionNotMounted('recompute');
    $component->call('callMountedAction');

    assertDatabaseCount('standing_snapshots', 2);
});

it('does not offer the recompute action when there is no edition', function (): void {
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(StandingsPage::class)->assertActionHidden('recompute');
});

it('lets only COA use the two actions', function (Role $role, bool $recompute, bool $decide): void {
    actingAs(Users::with($role));

    expect(StandingsPage::canRecompute())->toBe($recompute);
    expect(StandingsPage::canRecordTieDecision())->toBe($decide);
})->with([
    'admin' => [Role::Admin, false, false],
    'organizer' => [Role::Organizer, false, false],
    'tabulator' => [Role::Tabulator, true, true],
    'publication' => [Role::Publication, false, false],
    'volunteer' => [Role::Volunteer, false, false],
]);
