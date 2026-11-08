<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Organizer\Widgets\StandingsByDepartmentChart;
use App\Filament\Publication\Widgets\StandingsPreviewWidget;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('standings widgets', fn (): array => [
    'organizer chart' => ['organizer', StandingsByDepartmentChart::class, Role::Organizer],
    'publication preview' => ['publication', StandingsPreviewWidget::class, Role::Publication],
]);

it('shows the official points of the current edition', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    Livewire::test($widget)
        ->assertOk()
        ->assertSee('results only')
        ->assertDontSee('(Rehearsal)');
})->with('standings widgets');

it('lists the five best departments with rank, code, name and points in the preview', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    Livewire::test(StandingsPreviewWidget::class)
        ->assertCanSeeTableRecords([(string) Scene::BC, (string) Scene::CEAT])
        ->assertSeeInOrder(['CEAT', 'BC', 'CEAS', 'SHS', 'CHS'])
        ->assertSee('Business College')
        ->assertSee('Top 5 departments')
        ->assertSee('18.0')
        ->assertSee('17.0');
});

it('summarises the points of every department for assistive technology in the chart', function (): void {
    Filament::setCurrentPanel('organizer');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(StandingsByDepartmentChart::class)
        ->assertSee('Official points by department')
        ->assertSee('CEAT 18.0 points')
        ->assertSee('BC 17.0 points');
});

it('leaves the rehearsal marker to the panel band on a rehearsal edition', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    $world = StandingsWorld::standard(rehearsal: true);
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with($role));

    Livewire::test($widget)->assertOk()->assertDontSee('(Rehearsal)')->assertDontSee('Rehearsal edition.');
})->with('standings widgets');

it('shows an empty state when nothing has been computed', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::standard();
    actingAs(Users::with($role));

    Livewire::test($widget)->assertOk()->assertSee('No official standings yet');
})->with('standings widgets');

it('shows an empty state when there is no edition', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    actingAs(Users::with($role));

    Livewire::test($widget)->assertOk()->assertSee('No official standings yet');
})->with('standings widgets');

it('turns every other role away from the chart of SSG', function (): void {
    Filament::setCurrentPanel('organizer');
    StandingsWorld::forPages();

    foreach ([Role::Admin, Role::Tabulator, Role::Publication, Role::Volunteer] as $other) {
        actingAs(Users::with($other));

        expect(StandingsByDepartmentChart::canView())->toBeFalse();
        Livewire::test(StandingsByDepartmentChart::class)->assertForbidden();
    }

    actingAs(Users::with(Role::Organizer));

    expect(StandingsByDepartmentChart::canView())->toBeTrue();
});

it('turns every other role away from the preview of TVP', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();

    foreach ([Role::Admin, Role::Tabulator, Role::Organizer, Role::Volunteer] as $other) {
        actingAs(Users::with($other));

        expect(StandingsPreviewWidget::canView())->toBeFalse();
        Livewire::test(StandingsPreviewWidget::class)->assertForbidden();
    }

    actingAs(Users::with(Role::Publication));

    expect(StandingsPreviewWidget::canView())->toBeTrue();
});
it('puts the widgets on the dashboard of their panel', function (string $panel, string $widget, Role $role): void {
    StandingsWorld::forPages();
    actingAs(Users::with($role));

    get(route("filament.{$panel}.pages.panel-dashboard"))->assertOk()->assertSee($panel === 'organizer' ? 'Official points by department' : 'Top 5 departments');
})->with('standings widgets');

it('shows the overall score in the preview of a percentage-based edition', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPercentagePages();
    actingAs(Users::with(Role::Publication));

    Livewire::test(StandingsPreviewWidget::class)
        ->assertSee('Overall score')
        ->assertSeeInOrder(['BC', 'CEAT', 'CEAS'])
        ->assertSeeInOrder(['92.00 %', '88.00 %', '60.00 %']);
});

it('charts the overall score of a percentage-based edition', function (): void {
    Filament::setCurrentPanel('organizer');
    StandingsWorld::forPercentagePages();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(StandingsByDepartmentChart::class)
        ->assertSee('Official overall score by department')
        ->assertSee('BC 92.00 %')
        ->assertSee('CEAT 88.00 %');
});
