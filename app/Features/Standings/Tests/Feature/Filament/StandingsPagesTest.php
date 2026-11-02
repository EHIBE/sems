<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Filament\Coa\Pages\StandingsPage as CoaStandingsPage;
use App\Features\Standings\Filament\Ssg\Pages\StandingsPage as SsgStandingsPage;
use App\Features\Standings\Filament\Tvp\Pages\StandingsPage as TvpStandingsPage;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('standings pages', fn (): array => [
    'coa' => ['coa', CoaStandingsPage::class, Role::CoaMember],
    'tvp' => ['tvp', TvpStandingsPage::class, Role::TvpStaff],
    'ssg' => ['ssg', SsgStandingsPage::class, Role::SsgOfficer],
]);

it('shows the official standings of the current edition first, best rank on top', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSeeInOrder(['Orange Foxes', 'Red Lions', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSee('18.0')
        ->assertSee('17.0')
        ->assertSee('Official standings count approved and locked results only')
        ->assertDontSee('Includes unverified results')
        ->assertSee('Events counted');
})->with('standings pages');

it('opens at its panel address for its own role', function (string $panel, string $page, Role $role): void {
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    get("/{$panel}/standings")
        ->assertOk()
        ->assertSee('Standings')
        ->assertSee('Orange Foxes');
})->with('standings pages');

it('turns away a role that does not belong to the panel and sends a guest to the login', function (string $panel, string $page, Role $role): void {
    StandingsWorld::forPages();

    get("/{$panel}/standings")->assertRedirect("/{$panel}/login");

    foreach ([Role::JpgAdmin, Role::CoaMember, Role::TvpStaff, Role::SsgOfficer, Role::Volunteer] as $other) {
        if ($other === $role) {
            continue;
        }

        actingAs(Users::with($other));
        get("/{$panel}/standings")->assertForbidden();
    }
})->with('standings pages');

it('shows the projected standings with the label that they include unverified results', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->set('activeTab', 'projected')
        ->assertSee('Includes unverified results')
        ->assertSee('27.0')
        ->assertSee('26.0')
        ->assertSeeInOrder(['Red Lions', 'Orange Foxes', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertDontSee('Official standings count approved and locked results only');
})->with('standings pages');

it('falls back to the official view when the tab is forged to anything else', function (string $value): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::TvpStaff));

    Livewire::test(TvpStandingsPage::class)
        ->set('activeTab', $value)
        ->assertSee('Official standings count approved and locked results only')
        ->assertDontSee('27.0');
})->with(['released', 'unknown', '', 'PROJECTED']);

it('flags tied departments with a badge and names them in a notice', function (): void {
    Filament::setCurrentPanel('coa');
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with(Role::CoaMember));

    Livewire::test(CoaStandingsPage::class)
        ->assertSee('Tied')
        ->assertSee('Tied departments')
        ->assertSee('Rank 1: BC, CEAT')
        ->assertSee('COA records a manual decision before the champion is certified');
});

it('does not announce a tie when none exists', function (): void {
    Filament::setCurrentPanel('coa');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::CoaMember));

    Livewire::test(CoaStandingsPage::class)->assertDontSee('Tied departments');
});

it('opens the breakdown of a department with its result in every counted event', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::TvpStaff));

    $component = Livewire::test(TvpStandingsPage::class)->mountAction(TestAction::make('breakdown')->table((string) Scene::BC));

    $component->assertMountedActionModalSee(['BC Red Lions: 17.0 points', 'Basketball: rank 1, 10.0 points, gold', 'Volleyball: rank 2, 7.0 points, silver']);
});

it('shows a forfeit in the breakdown without a rank', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::TvpStaff));

    $component = Livewire::test(TvpStandingsPage::class)->set('activeTab', 'projected');

    $component->mountAction(TestAction::make('breakdown')->table((string) Scene::CHS));
    $component->assertMountedActionModalSee(['CHS Green Wolves: 4.0 points', 'Chess: Forfeit, 0.0 points']);
});

it('opens no breakdown for a department the standings do not hold', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::TvpStaff));

    $component = Livewire::test(TvpStandingsPage::class)->mountAction(TestAction::make('breakdown')->table('12345'));

    expect($component->get('mountedActions'))->toBe([]);
});

it('says so in the breakdown of a department that has no counted result yet', function (): void {
    Filament::setCurrentPanel('tvp');
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2]);

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with(Role::TvpStaff));

    $component = Livewire::test(TvpStandingsPage::class)->mountAction(TestAction::make('breakdown')->table((string) Scene::SHS));

    $component->assertMountedActionModalSee(['SHS Blue Hawks: 0.0 points', 'No counted results for this department yet.']);
});

it('says so when there is no active or selected edition and shows no table', function (): void {
    Filament::setCurrentPanel('tvp');
    actingAs(Users::with(Role::TvpStaff));

    Livewire::test(TvpStandingsPage::class)
        ->assertSee('There is no active or selected edition')
        ->assertDontSee('Official standings count');
});

it('says so when nothing has been computed yet', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::standard();
    actingAs(Users::with(Role::TvpStaff));

    Livewire::test(TvpStandingsPage::class)
        ->assertSee('Nothing has been computed for this view yet.')
        ->assertSee('No standings yet');
});

it('shows only the standings of the current edition', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    $other = EditionFactory::new()->rehearsal()->createOne();
    StandingSnapshotFactory::new()->forEdition($other->id)->withPayload([
        'schema_version' => 1,
        'rows' => [[
            'department_id' => 9,
            'department_code' => 'ZZZ',
            'department_name' => 'Other edition department',
            'team_name' => 'Other Team',
            'color_fill' => null,
            'color_text' => null,
            'color_outline' => null,
            'rank' => 1,
            'total_points_tenths' => 990,
            'gold' => 0,
            'silver' => 0,
            'bronze' => 0,
            'events_counted' => 0,
            'forfeit_count' => 0,
            'tied' => false,
            'lines' => [],
        ]],
        'events' => [],
    ])->createOne();
    actingAs(Users::with(Role::TvpStaff));

    Livewire::test(TvpStandingsPage::class)
        ->assertDontSee('Other Team')
        ->assertDontSee('99.0');
});

it('encodes department names that contain markup', function (): void {
    Filament::setCurrentPanel('tvp');
    $world = StandingsWorld::build();
    StandingSnapshotFactory::new()->forEdition($world->editionId)->withPayload([
        'schema_version' => 1,
        'rows' => [[
            'department_id' => 1,
            'department_code' => '<b>BC</b>',
            'department_name' => 'Business',
            'team_name' => '<script>alert(1)</script>',
            'color_fill' => null,
            'color_text' => null,
            'color_outline' => null,
            'rank' => 1,
            'total_points_tenths' => 10,
            'gold' => 0,
            'silver' => 0,
            'bronze' => 0,
            'events_counted' => 0,
            'forfeit_count' => 0,
            'tied' => false,
            'lines' => [],
        ]],
        'events' => [],
    ])->createOne();
    actingAs(Users::with(Role::TvpStaff));

    Livewire::test(TvpStandingsPage::class)
        ->assertSee('<script>alert(1)</script>')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<b>BC</b>');
});

it('locks the edition the page was opened on so a client cannot point it elsewhere', function (): void {
    Filament::setCurrentPanel('tvp');
    $world = StandingsWorld::forPages();
    actingAs(Users::with(Role::TvpStaff));

    $attempt = fn () => Livewire::test(TvpStandingsPage::class)->set('editionId', $world->editionId + 1);

    expect($attempt)->toThrow(CannotUpdateLockedPropertyException::class);
});

it('lets the four staff roles open the page and refuses a volunteer', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(CoaStandingsPage::canAccess())->toBe($allowed);
    expect(TvpStandingsPage::canAccess())->toBe($allowed);
    expect(SsgStandingsPage::canAccess())->toBe($allowed);
})->with([
    'jpg_admin' => [Role::JpgAdmin, true],
    'ssg_officer' => [Role::SsgOfficer, true],
    'coa_member' => [Role::CoaMember, true],
    'tvp_staff' => [Role::TvpStaff, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses to mount for a volunteer', function (): void {
    Filament::setCurrentPanel('tvp');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Volunteer));

    Livewire::test(TvpStandingsPage::class)->assertForbidden();
});

it('has no recompute or tie decision action on the read-only pages', function (string $panel, string $page): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($panel === 'tvp' ? Role::TvpStaff : Role::SsgOfficer));

    Livewire::test($page)
        ->assertActionDoesNotExist('recompute')
        ->assertActionDoesNotExist('recordTieDecision');
})->with([
    'tvp' => ['tvp', TvpStandingsPage::class],
    'ssg' => ['ssg', SsgStandingsPage::class],
]);

it('ranks a percentage-based edition by overall score and shows it next to the points', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPercentagePages();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSee('Percentage-based overall scoring')
        ->assertSee('Overall score')
        ->assertSeeInOrder(['Red Lions', 'Orange Foxes', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSeeInOrder(['92.00 %', '88.00 %', '60.00 %', '40.00 %', '20.00 %'])
        ->assertDontSee('Tied departments');
})->with('standings pages');

it('breaks a department down by category in a percentage-based edition', function (): void {
    Filament::setCurrentPanel('coa');
    StandingsWorld::forPercentagePages();
    actingAs(Users::with(Role::CoaMember));

    Livewire::test(CoaStandingsPage::class)
        ->mountAction(TestAction::make('breakdown')->table((string) Scene::BC))
        ->assertMountedActionModalSee([
            'BC Red Lions: 92.00 %',
            'Sports (weight 60.00 %): 10.0 points, category score 100.00 %, adds 60.00 %',
            'Academics (weight 40.00 %): 8.0 points, category score 80.00 %, adds 32.00 %',
            'Basketball: rank 1, 10.0 points, gold',
        ]);
});

it('shows no overall score column for accumulated points', function (): void {
    Filament::setCurrentPanel('coa');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::CoaMember));

    Livewire::test(CoaStandingsPage::class)
        ->assertDontSee('Overall score')
        ->assertDontSee('Percentage-based overall scoring');
});
