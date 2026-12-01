<?php

declare(strict_types=1);

use App\Features\Reporting\Tests\Support\ReportFiles;
use App\Features\Standings\Tests\Support\FrozenClock;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Organizer\Pages\DayPointsPage as OrganizerDayPointsPage;
use App\Filament\Publication\Pages\DayPointsPage as PublicationDayPointsPage;
use App\Filament\Tabulator\Pages\DayPointsPage as TabulatorDayPointsPage;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;
use Database\Factories\EventFactory;
use Database\Factories\RoundFactory;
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

function scheduledDayWorld(): StandingsWorld
{
    FrozenClock::at('2026-12-14 12:00:00');
    $world = StandingsWorld::forPages();

    foreach ([StandingsWorld::BASKETBALL => '2026-12-14 02:00:00', StandingsWorld::VOLLEYBALL => '2026-12-14 04:00:00', StandingsWorld::CHESS => '2026-12-15 02:00:00'] as $eventId => $endsAt) {
        EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $eventId]);
        $end = CarbonImmutable::parse($endsAt, 'UTC');
        RoundFactory::new()->forEvent($eventId)->scheduled($end->subHour(), $end, $eventId === StandingsWorld::CHESS ? '2' : '1')->createOne();
    }

    return $world;
}

it('shows the final official day points of today with the running total and the projected points', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    scheduledDayWorld();
    actingAs(Users::with($role));

    Livewire::test($page)
        ->assertOk()
        ->assertSet('day', '2026-12-14')
        ->assertSee('Day 1 · Mon 14 Dec is final')
        ->assertSee('Final as of 14 Dec 2026 20:00 Manila time')
        ->assertSeeInOrder(['Orange Foxes', 'Red Lions', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSee('18.0')
        ->assertSee('Projected day points');
})->with('day points pages');

it('opens at its panel address for its own role and refuses every other role and a guest', function (string $panel, string $page, Role $role): void {
    scheduledDayWorld();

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
    scheduledDayWorld();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationDayPointsPage::class)
        ->set('day', '2026-12-15')
        ->assertSee('Day 2 · Tue 15 Dec is provisional')
        ->assertSee('Still open: Chess');
});

it('falls back to the default day when the day is forged outside the edition, and locks the edition', function (): void {
    Filament::setCurrentPanel('publication');
    scheduledDayWorld();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationDayPointsPage::class)->set('day', '2030-01-01');

    $component->assertSet('day', '2026-12-14');

    expect(fn () => $component->set('editionId', 999))->toThrow(CannotUpdateLockedPropertyException::class);
});

it('builds the post text on the server from the same numbers as the table', function (): void {
    Filament::setCurrentPanel('publication');
    scheduledDayWorld();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationDayPointsPage::class)
        ->mountAction(TestAction::make('copyForPosting'))
        ->assertActionDataSet(fn (array $data): bool => str_contains((string) $data['post'], "Final as of 14 Dec 2026 20:00 Manila time\n\n1. CEAT Orange Foxes: +18.0 today, 18.0 total"));
});

it('exports the day points with the day and the status line', function (): void {
    Filament::setCurrentPanel('tabulator');
    scheduledDayWorld();
    actingAs(Users::with(Role::Tabulator));

    $test = Livewire::test(TabulatorDayPointsPage::class)->callAction(TestAction::make('export'), data: ['format' => 'csv'])->assertHasNoActionErrors();
    $rows = ReportFiles::csv((string) base64_decode((string) data_get($test->__get('effects'), 'download.content'), true));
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
