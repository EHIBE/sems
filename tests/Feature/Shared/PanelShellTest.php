<?php

declare(strict_types=1);

use App\Features\Accounts\Models\User;
use App\Features\Editions\Models\Edition;
use App\Filament\Components\Auth\SemsLogin;
use App\Filament\Components\Panel\StaffPanel;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use App\Filament\Tabulator\Pages\ReviewQueuePage;
use App\Providers\Filament\FeaturePanelProvider;
use App\Shared\Settings\Branding;
use Database\Seeders\BrandingSeeder;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\View\Components\ButtonComponent;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\seed;

function panelUser(StaffPanel $panel): User
{
    $factory = User::factory();

    return match ($panel) {
        StaffPanel::Admin => $factory->admin()->create(),
        StaffPanel::Organizer => $factory->organizer()->create(),
        StaffPanel::Tabulator => $factory->tabulator()->create(['email' => 'coa.shell@example.test']),
        StaffPanel::Publication => $factory->publication()->create(),
    };
}

it('emits the light and the dark accent ink of each panel into its head', function (StaffPanel $panel): void {
    $accent = $panel->accent();

    expect($accent->variables())
        ->toContain('--sems-accent:'.$accent->accent)
        ->toContain(':root{--sems-accent:'.$accent->accent.';--sems-accent-ink:'.$accent->ink.';')
        ->toContain('--sems-accent-dark-tint:'.$accent->darkTint)
        ->toContain('.dark{--sems-accent-ink:'.$accent->darkInk.'}');

    get('/'.$panel->value.'/login')
        ->assertOk()
        ->assertSee('.dark{--sems-accent-ink:'.$accent->darkInk.'}', false);
})->with(StaffPanel::cases());

it('keeps the accent ink readable on light and dark surfaces', function (StaffPanel $panel): void {
    $accent = $panel->accent();

    expect(Color::calculateContrastRatio($accent->ink, '#FFFFFF'))->toBeGreaterThanOrEqual(Color::WCAG_AA_TEXT)
        ->and(Color::calculateContrastRatio($accent->darkInk, '#18181B'))->toBeGreaterThanOrEqual(Color::WCAG_AA_TEXT);
})->with(StaffPanel::cases());

it('never sets the SSG yellow as text, only as a fill', function (): void {
    $accent = StaffPanel::Organizer->accent();

    expect($accent->accent)->toBe('#FFC000')
        ->and($accent->ink)->not->toBe('#FFC000')
        ->and($accent->darkInk)->not->toBe('#FFC000')
        ->and($accent->darkTint)->toBe('#FFC000');
});

it('keeps the organisation bar colour distinct per panel in both modes', function (): void {
    $bars = array_map(static fn (StaffPanel $panel): string => $panel->accent()->accent, StaffPanel::cases());

    expect(array_unique($bars))->toHaveCount(count(StaffPanel::cases()))
        ->and(file_get_contents(resource_path('css/filament/panel/theme.css')))->not->toContain('--sems-accent-on-dark');
});

it('gives every panel the NDDU green primary palette', function (StaffPanel $panel): void {
    expect(Filament::getPanel($panel->value)->getColors())->toBe(['primary' => FeaturePanelProvider::PRIMARY_PALETTE]);
})->with(StaffPanel::cases());

it('renders primary buttons on the real NDDU green with readable labels in light and dark mode', function (): void {
    $palette = array_map(Color::convertToOklch(...), FeaturePanelProvider::PRIMARY_PALETTE);
    $map = ButtonComponent::make()->getColorMap($palette);
    $label = static fn (int $shade): string => $palette[$shade] ?? '#FFFFFF';

    expect(Color::convertToHex($palette[$map['bg']]))->toBe('#0b5d33');

    foreach ([['bg', 'text'], ['hover:bg', 'hover:text'], ['dark:bg', 'dark:text'], ['dark:hover:bg', 'dark:hover:text']] as [$background, $text]) {
        expect(Color::calculateContrastRatio($palette[$map[$background]], $label($map[$text])))
            ->toBeGreaterThanOrEqual(Color::WCAG_AA_TEXT);
    }
});

it('removes the stock account widget from every panel', function (StaffPanel $panel): void {
    expect(Filament::getPanel($panel->value)->getWidgets())->not->toContain(AccountWidget::class);
})->with(StaffPanel::cases());

it('opens the COA panel on the verification queue', function (): void {
    actingAs(panelUser(StaffPanel::Tabulator));

    get('/tabulator')->assertRedirect(ReviewQueuePage::getUrl(panel: 'tabulator'));
});

it('opens the TVP panel on the live feed', function (): void {
    actingAs(panelUser(StaffPanel::Publication));

    get('/publication')->assertRedirect(ResultFeedResource::getUrl('index', panel: 'publication'));
});

it('keeps the dashboard as the home of the JPG and SSG panels', function (StaffPanel $panel): void {
    actingAs(panelUser($panel));

    get('/'.$panel->value)->assertOk()->assertSee('Dashboard');
})->with([StaffPanel::Admin, StaffPanel::Organizer]);

it('keeps the dashboard reachable in the COA and TVP panels', function (StaffPanel $panel): void {
    actingAs(panelUser($panel));

    get('/'.$panel->value.'/dashboard')->assertOk();
})->with([StaffPanel::Tabulator, StaffPanel::Publication]);

it('sends a COA member to the queue after signing in', function (): void {
    $user = panelUser(StaffPanel::Tabulator);
    Filament::setCurrentPanel('tabulator');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel('tabulator')->getUrl());

    get('/tabulator')->assertRedirect(ReviewQueuePage::getUrl(panel: 'tabulator'));
});

it('carries the SEMS lockup, the organisation and the edition in the green band', function (StaffPanel $panel): void {
    Storage::fake(Branding::DISK);
    seed(BrandingSeeder::class);
    Edition::factory()->real()->active()->create(['name' => 'Intramurals 2026']);
    actingAs(panelUser($panel));

    get(route('filament.'.$panel->value.'.pages.panel-dashboard'))
        ->assertOk()
        ->assertSee('class="sems-band"', false)
        ->assertSee($panel->label().' panel')
        ->assertSee($panel->organisation().' logo')
        ->assertSee('Intramurals 2026')
        ->assertDontSee('sems-sidebar-org', false)
        ->assertSee('images/brand/sems-lockup.svg', false)
        ->assertSee('images/brand/sems-lockup-dark.svg', false);
})->with(StaffPanel::cases());

it('names a rehearsal edition in the band and leaves the rehearsal marker to the rehearsal band', function (): void {
    Edition::factory()->rehearsal()->active()->create(['name' => 'Training day']);
    actingAs(panelUser(StaffPanel::Tabulator));

    get(route('filament.tabulator.pages.panel-dashboard'))
        ->assertOk()
        ->assertSee('<span class="sems-band-edition">Training day</span>', false)
        ->assertDontSee('Training day, rehearsal edition')
        ->assertSee('Rehearsal edition: training data, never published');
});

it('shows the rehearsal band only while the current edition is a rehearsal edition', function (): void {
    actingAs(panelUser(StaffPanel::Tabulator));

    get('/tabulator/dashboard')->assertOk()->assertDontSee('Rehearsal edition: training data, never published');

    $rehearsal = Edition::factory()->rehearsal()->active()->create();

    get('/tabulator/dashboard')->assertOk()->assertSee('Rehearsal edition: training data, never published');

    Edition::factory()->real()->active()->create(['year' => $rehearsal->year + 1]);

    get('/tabulator/dashboard')->assertOk()->assertDontSee('Rehearsal edition: training data, never published');
});

it('sends a guest on a protected web route to the default panel login', function (): void {
    Route::middleware(['web', 'auth'])->get('probe/staff-only', fn (): string => 'staff only');

    get('/probe/staff-only')->assertRedirect(Filament::getDefaultPanel()->getLoginUrl());

    expect(Filament::getDefaultPanel()->getId())->toBe('admin');
});
