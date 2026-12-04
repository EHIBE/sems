<?php

declare(strict_types=1);

use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\Tests\Support\Scene;
use App\Features\Standings\Tests\Support\StandingsWorld;
use App\Features\Standings\Tests\Support\Users;
use App\Filament\Organizer\Pages\StandingsPage as OrganizerStandingsPage;
use App\Filament\Publication\Pages\StandingsPage as PublicationStandingsPage;
use App\Filament\Tabulator\Pages\StandingsPage as TabulatorStandingsPage;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Database\Factories\CategoryFactory;
use Database\Factories\EditionFactory;
use Database\Factories\StandingSnapshotFactory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

dataset('standings pages', fn (): array => [
    'tabulator' => ['tabulator', TabulatorStandingsPage::class, Role::Tabulator],
    'publication' => ['publication', PublicationStandingsPage::class, Role::Publication],
    'organizer' => ['organizer', OrganizerStandingsPage::class, Role::Organizer],
]);

dataset('projected standings pages', fn (): array => [
    'tabulator' => ['tabulator', TabulatorStandingsPage::class, Role::Tabulator],
    'publication' => ['publication', PublicationStandingsPage::class, Role::Publication],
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

    foreach ([Role::Admin, Role::Tabulator, Role::Publication, Role::Organizer, Role::Volunteer] as $other) {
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
})->with('projected standings pages');

it('gives SSG no projected tab and keeps it on the official standings when the tab is forged', function (): void {
    Filament::setCurrentPanel('organizer');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Organizer));

    Livewire::test(OrganizerStandingsPage::class)
        ->assertDontSee('Projected')
        ->set('activeTab', 'projected')
        ->assertSee('Official standings count approved and locked results only')
        ->assertDontSee('Includes unverified results')
        ->assertDontSee('27.0');
});

it('falls back to the official view when the tab is forged to anything else', function (string $value): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->set('activeTab', $value)
        ->assertSee('Official standings count approved and locked results only')
        ->assertDontSee('27.0');
})->with(['released', 'unknown', '', 'PROJECTED']);

it('flags tied teams with a badge and names them in a notice', function (): void {
    Filament::setCurrentPanel('tabulator');
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(TabulatorStandingsPage::class)
        ->assertSee('Tied')
        ->assertSee('Tied teams')
        ->assertSee('Rank 1: BC, CEAT')
        ->assertSee('COA records a manual decision before the champion is certified');
});

it('does not announce a tie when none exists', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(TabulatorStandingsPage::class)->assertDontSee('Tied teams');
});

it('opens the breakdown of a team with its result in every counted event', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationStandingsPage::class)->mountAction(TestAction::make('breakdown')->table((string) Scene::BC));

    $component->assertMountedActionModalSee(['BC Red Lions: 17.0 points', 'By event', 'Total points', 'Basketball', 'Rank 1', '10.0', 'Gold', 'Volleyball', 'Rank 2', '7.0', 'Silver']);
});

it('encodes team and event names that contain markup in the breakdown', function (): void {
    Filament::setCurrentPanel('publication');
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
            'total_points_tenths' => 100,
            'gold' => 1,
            'silver' => 0,
            'bronze' => 0,
            'events_counted' => 1,
            'forfeit_count' => 0,
            'tied' => false,
            'lines' => [[
                'event_id' => 1,
                'category_id' => 1,
                'event_name' => '<img src=x onerror=alert(2)>',
                'status' => 'competing',
                'displayed_rank' => 1,
                'points_tenths' => 100,
                'medal' => 'gold',
                'deducted_tenths' => 0,
            ]],
        ]],
        'events' => [],
    ])->createOne();
    actingAs(Users::with(Role::Publication));

    $page = Livewire::test(PublicationStandingsPage::class)
        ->mountAction(TestAction::make('breakdown')->table('1'));
    $page->assertMountedActionModalSee(['<script>alert(1)</script>', '<img src=x onerror=alert(2)>']);
    $page->assertMountedActionModalDontSeeHtml(['<script>alert(1)</script>', '<img src=x onerror=alert(2)>', '<b>BC</b>']);
});

it('shows a deduction in the breakdown with the points that count', function (): void {
    Filament::setCurrentPanel('publication');
    $world = StandingsWorld::build();
    StandingSnapshotFactory::new()->forEdition($world->editionId)->withPayload([
        'schema_version' => 1,
        'rows' => [[
            'department_id' => 1,
            'department_code' => 'BC',
            'department_name' => 'Business',
            'team_name' => 'Lions',
            'color_fill' => null,
            'color_text' => null,
            'color_outline' => null,
            'rank' => 1,
            'total_points_tenths' => 80,
            'gold' => 1,
            'silver' => 0,
            'bronze' => 0,
            'events_counted' => 1,
            'forfeit_count' => 0,
            'tied' => false,
            'lines' => [[
                'event_id' => 1,
                'category_id' => 1,
                'event_name' => 'Dance',
                'status' => 'competing',
                'displayed_rank' => 1,
                'points_tenths' => 100,
                'medal' => 'gold',
                'deducted_tenths' => 20,
            ]],
        ]],
        'events' => [],
    ])->createOne();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->mountAction(TestAction::make('breakdown')->table('1'))
        ->assertMountedActionModalSee(['Dance', 'Deducted', 'Counted', '-2.0', '8.0']);
});

it('shows a forfeit in the breakdown without a rank', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationStandingsPage::class)->set('activeTab', 'projected');

    $component->mountAction(TestAction::make('breakdown')->table((string) Scene::CHS));
    $component->assertMountedActionModalSee(['CHS Green Wolves: 4.0 points', 'Chess', 'Forfeit', '0.0']);
});

it('opens no breakdown for a team the standings do not hold', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationStandingsPage::class)->mountAction(TestAction::make('breakdown')->table('12345'));

    expect($component->get('mountedActions'))->toBe([]);
});

it('says so in the breakdown of a team that has no counted result yet', function (): void {
    Filament::setCurrentPanel('publication');
    $world = StandingsWorld::standard();
    $world->approve(StandingsWorld::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2]);

    app(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);
    actingAs(Users::with(Role::Publication));

    $component = Livewire::test(PublicationStandingsPage::class)->mountAction(TestAction::make('breakdown')->table((string) Scene::SHS));

    $component->assertMountedActionModalSee(['SHS Blue Hawks: 0.0 points', 'No counted results for this team yet.']);
});

it('says so when there is no active or selected edition and shows no table', function (): void {
    Filament::setCurrentPanel('publication');
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->assertSee('There is no active or selected edition')
        ->assertDontSee('Official standings count');
});

it('says so when nothing has been computed yet', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::standard();
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->assertSee('Nothing has been computed for this view yet.')
        ->assertSee('No standings yet');
});

it('shows only the standings of the current edition', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    $other = EditionFactory::new()->rehearsal()->createOne();
    StandingSnapshotFactory::new()->forEdition($other->id)->withPayload([
        'schema_version' => 1,
        'rows' => [[
            'department_id' => 9,
            'department_code' => 'ZZZ',
            'department_name' => 'Other edition team',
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
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->assertDontSee('Other Team')
        ->assertDontSee('99.0');
});

it('encodes team names that contain markup', function (): void {
    Filament::setCurrentPanel('publication');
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
    actingAs(Users::with(Role::Publication));

    Livewire::test(PublicationStandingsPage::class)
        ->assertSee('<script>alert(1)</script>')
        ->assertDontSeeHtml('<script>alert(1)</script>')
        ->assertDontSeeHtml('<b>BC</b>');
});

it('locks the edition the page was opened on so a client cannot point it elsewhere', function (): void {
    Filament::setCurrentPanel('publication');
    $world = StandingsWorld::forPages();
    actingAs(Users::with(Role::Publication));

    $attempt = fn () => Livewire::test(PublicationStandingsPage::class)->set('editionId', $world->editionId + 1);

    expect($attempt)->toThrow(CannotUpdateLockedPropertyException::class);
});

it('lets the four staff roles open the page and refuses a volunteer', function (Role $role, bool $allowed): void {
    actingAs(Users::with($role));

    expect(TabulatorStandingsPage::canAccess())->toBe($allowed);
    expect(PublicationStandingsPage::canAccess())->toBe($allowed);
    expect(OrganizerStandingsPage::canAccess())->toBe($allowed);
})->with([
    'admin' => [Role::Admin, true],
    'organizer' => [Role::Organizer, true],
    'tabulator' => [Role::Tabulator, true],
    'publication' => [Role::Publication, true],
    'volunteer' => [Role::Volunteer, false],
]);

it('refuses to mount for a volunteer', function (): void {
    Filament::setCurrentPanel('publication');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Volunteer));

    Livewire::test(PublicationStandingsPage::class)->assertForbidden();
});

it('has no recompute or tie decision action on the read-only pages', function (string $panel, string $page): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    actingAs(Users::with($panel === 'publication' ? Role::Publication : Role::Organizer));

    Livewire::test($page)
        ->assertActionDoesNotExist('recompute')
        ->assertActionDoesNotExist('recordTieDecision');
})->with([
    'publication' => ['publication', PublicationStandingsPage::class],
    'organizer' => ['organizer', OrganizerStandingsPage::class],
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
        ->assertDontSee('Tied teams');
})->with('standings pages');

it('breaks a team down by category in a percentage-based edition', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPercentagePages();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(TabulatorStandingsPage::class)
        ->mountAction(TestAction::make('breakdown')->table((string) Scene::BC))
        ->assertMountedActionModalSee([
            'BC Red Lions: 92.00 %',
            'By category',
            'Overall score',
            'Sports',
            '60.00 %',
            '100.00 %',
            '+60.00 %',
            'Academics',
            '40.00 %',
            '80.00 %',
            '+32.00 %',
            'Basketball',
            'Rank 1',
            'Gold',
        ]);
});

it('shows no overall score column for accumulated points', function (): void {
    Filament::setCurrentPanel('tabulator');
    StandingsWorld::forPages();
    actingAs(Users::with(Role::Tabulator));

    Livewire::test(TabulatorStandingsPage::class)
        ->assertDontSee('Overall score')
        ->assertDontSee('Percentage-based overall scoring');
});

function standingsCategories(): void
{
    CategoryFactory::new()->createOne(['id' => StandingsWorld::SPORTS, 'name' => 'Sports', 'sort' => 1]);
    CategoryFactory::new()->createOne(['id' => StandingsWorld::ACADEMICS, 'name' => 'Academic', 'sort' => 2]);
}

it('ranks the official standings by one category and keeps the choice in the address', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    standingsCategories();
    actingAs(Users::with($role));

    Livewire::withQueryParams(['category' => (string) StandingsWorld::SPORTS])
        ->test($page)
        ->assertSet('category', (string) StandingsWorld::SPORTS)
        ->assertSee('Ranked by Sports points only')
        ->assertSeeInOrder(['Orange Foxes', 'Red Lions', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSee('18.0')
        ->assertSee('17.0');
})->with('standings pages');

it('follows the projected standings in a category view and lists only categories with a counted event', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    standingsCategories();
    actingAs(Users::with($role));

    $standings = Livewire::test($page);

    $standings->assertFormFieldExists('category')->assertSee('All categories');
    $standings->set('activeTab', 'projected')
        ->set('category', (string) StandingsWorld::ACADEMICS)
        ->assertSee('Ranked by Academic points only')
        ->assertSeeInOrder(['Red Lions', 'Orange Foxes', 'Black Mantas', 'Blue Hawks', 'Green Wolves'])
        ->assertSee('10.0')
        ->assertDontSee('27.0');
    $standings->set('activeTab', 'official')
        ->assertDontSee('Ranked by Academic points only')
        ->assertSee('18.0');
})->with('projected standings pages');

it('falls back to all categories for a forged or unknown category and loads the categories once', function (string $panel, string $page, Role $role): void {
    Filament::setCurrentPanel($panel);
    StandingsWorld::forPages();
    standingsCategories();
    actingAs(Users::with($role));
    DB::enableQueryLog();

    $standings = Livewire::withQueryParams(['category' => '999 or 1=1'])->test($page);

    $standings->assertDontSee('Ranked by')->assertSee('18.0');
    $standings->set('category', '999')->assertDontSee('Ranked by')->assertSee('Orange Foxes');

    $categoryQueries = array_filter(DB::getQueryLog(), static fn (array $query): bool => str_contains($query['query'], '"categories"'));

    expect(count($categoryQueries))->toBeLessThanOrEqual(3);
})->with('standings pages');
