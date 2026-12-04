<?php

declare(strict_types=1);

use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Organizer\Pages\DayPointsPage as OrganizerDayPointsPage;
use App\Filament\Publication\Pages\DayPointsPage as PublicationDayPointsPage;
use App\Filament\Tabulator\Pages\DayPointsPage as TabulatorDayPointsPage;
use App\Shared\Authorization\Role;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('day points pages', fn (): array => [
    'tabulator' => ['tabulator', TabulatorDayPointsPage::class, Role::Tabulator],
    'publication' => ['publication', PublicationDayPointsPage::class, Role::Publication],
    'organizer' => ['organizer', OrganizerDayPointsPage::class, Role::Organizer],
]);

it('shows the final official day points of today with the running total and the projected points', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forDayPoints();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSet('day', '2026-12-14')
        ->assertSee('Day 1 · Mon 14 Dec is final')
        ->assertSee('Final as of 14 Dec 2026 20:00 Manila time')
        ->assertSeeInOrder(['Orange Foxes', 'Red Lions', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSee('18.0');
})->with('day points pages');

it('shows the projected day points to TVP and COA and never to SSG', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forDayPoints();
    actingAs(Users::with($role));

    $component = Livewire::test($page);

    $role === Role::Organizer
        ? $component->assertDontSee('Projected day points')->assertTableColumnHidden('projected_day_points')
        : $component->assertSee('Projected day points');
})->with('day points pages');

it('opens at its panel address for its own role and refuses every other role and a guest', function (string $panel, string $page, Role $role): void {
    StandingsWorld::forDayPoints();

    get("/{$panel}/day-points")->assertRedirect("/{$panel}/login");

    actingAs(Users::with($role));
    get("/{$panel}/day-points")->assertOk()->assertSee('Day points');

    foreach ([Role::Admin, Role::Tabulator, Role::Publication, Role::Organizer, Role::Volunteer] as $other) {
        if ($other !== $role) {
            actingAs(Users::with($other));
            get("/{$panel}/day-points")->assertForbidden();
        }
    }
})->with('day points pages');

it('switches to a provisional day and lists the events still open', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forDayPoints();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationDayPointsPage::class)
        ->set('day', '2026-12-15')
        ->assertSee('Day 2 · Tue 15 Dec is provisional')
        ->assertSee('Still open: Chess');
});

it('falls back to the default day when the day is forged outside the edition, and locks the edition', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forDayPoints();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationDayPointsPage::class)->set('day', '2030-01-01');

    $component->assertSet('day', '2026-12-14');

    expect(fn () => $component->set('editionId', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('builds the post text on the server from the same numbers as the table', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forDayPoints();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationDayPointsPage::class)
        ->mountAction(TestAction::make('copyForPosting'))
        ->assertActionDataSet(fn (array $data): bool => is_string($data['post'] ?? null) && str_contains($data['post'], "Final as of 14 Dec 2026 20:00 Manila time\n\n1. CEAT Orange Foxes: +18.0 today, 18.0 total"));
});

it('exports the day points with the day and the status line', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forDayPoints();
    actingAs(Users::with(Role::Tabulator));

    $test = Livewire::test(TabulatorDayPointsPage::class)->callAction(TestAction::make('export'), data: ['format' => 'csv'])->assertHasNoActionErrors();
    $content = data_get($test->__get('effects'), 'download.content');
    $rows = ReportFiles::csv(is_string($content) ? (string) base64_decode($content, true) : '');
    $text = implode("\n", array_map(static fn (array $row): string => implode(',', $row), $rows));

    expect($text)->toContain('Rank,Team,Day points,Running total,Change,Projected day points')
        ->and($text)->toContain('Orange Foxes,18.0,18.0')
        ->and($text)->toContain('Final as of 14 Dec 2026 20:00 Manila time');
});

it('says so when there is no edition', function (): void {
    Filament::setCurrentPanel('organizer');
    actingAs(Users::with(Role::Organizer));

    Livewire::test(OrganizerDayPointsPage::class)->assertSee('There is no active or selected edition');
});

it('compares two days side by side with the points of each day, the difference and both ranks', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forDayPoints();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertSet('compare', false)
        ->set('compare', true)
        ->assertSet('dayA', '2026-12-14')
        ->assertSet('dayB', '2026-12-15')
        ->assertSee(['Day 1 · Mon 14 Dec', 'Day 2 · Tue 15 Dec', 'Difference', 'Rank after Day 1 · Mon 14 Dec', 'Orange Foxes'])
        ->assertDontSee('Projected day points');
})->with('day points pages');

it('says compare days needs two days when the edition has fewer than two', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationDayPointsPage::class)
        ->set('compare', true)
        ->assertSee('No days to compare yet');
});
