<?php

declare(strict_types=1);

use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Organizer\Widgets\TodaysPointsWidget as OrganizerTodaysPointsWidget;
use App\Filament\Publication\Widgets\TodaysPointsWidget as PublicationTodaysPointsWidget;
use App\Filament\Tabulator\Widgets\TodaysPointsWidget as TabulatorTodaysPointsWidget;
use App\Shared\Authorization\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

dataset('todays points widgets', fn (): array => [
    'organizer' => ['organizer', OrganizerTodaysPointsWidget::class, Role::Organizer],
    'tabulator' => ['tabulator', TabulatorTodaysPointsWidget::class, Role::Tabulator],
    'publication' => ['publication', PublicationTodaysPointsWidget::class, Role::Publication],
]);

it('shows the official points of today per team with the status and links to the Day points page', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forDayPoints();
    actingAs(Users::with($role));

    Livewire::test($widget)
        ->assertSee("Today's points")
        ->assertSee('Day 1 · Mon 14 Dec. Final as of 14 Dec 2026 20:00 Manila time.')
        ->assertSeeInOrder(['1. CEAT Orange Foxes', '18.0 total', '+18.0', '2. BC Red Lions', '17.0 total', '+17.0'])
        ->assertSee("/{$panel}/day-points");
})->with('todays points widgets');

it('is hidden from roles that may not view the standings', function (string $panel, string $widget, Role $role): void {
    Filament::setCurrentPanel($panel);
    actingAs(Users::with($role));
    $allowed = $widget::canView() === true;
    actingAs(Users::with(Role::Volunteer));

    expect($allowed)->toBeTrue()
        ->and($widget::canView() === true)->toBeFalse();
})->with('todays points widgets');

it('says so when nothing official is computed yet', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::standard();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationTodaysPointsWidget::class)
        ->assertSee('No day points yet')
        ->assertSee('Official points per day appear once a scored event is scheduled.');
});
