<?php

declare(strict_types=1);

use App\Features\Accounts\Filament\Support\SemsLogin;
use App\Features\Accounts\Models\User;
use App\Features\Editions\Models\Edition;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource;
use App\Features\Verification\Filament\Coa\Pages\ReviewQueuePage;
use App\Providers\Filament\FeaturePanelProvider;
use App\Shared\Filament\StaffPanel;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\View\Components\ButtonComponent;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

function panelUser(StaffPanel $panel): User
{
    $factory = User::factory();

    return match ($panel) {
        StaffPanel::Jpg => $factory->jpgAdmin()->create(),
        StaffPanel::Ssg => $factory->ssgOfficer()->create(),
        StaffPanel::Coa => $factory->coaMember()->create(['email' => 'coa.shell@example.test']),
        StaffPanel::Tvp => $factory->tvpStaff()->create(),
    };
}

it('emits the light and the dark accent ink of each panel into its head', function (StaffPanel $panel): void {
    $accent = $panel->accent();

    expect($accent->variables())
        ->toContain('--sems-accent:'.$accent->accent)
        ->toContain(':root{--sems-accent:'.$accent->accent.';--sems-accent-ink:'.$accent->ink.';')
        ->toContain('.dark{--sems-accent-ink:'.$accent->onDark.'}');

    get('/'.$panel->value.'/login')
        ->assertOk()
        ->assertSee('.dark{--sems-accent-ink:'.$accent->onDark.'}', false);
})->with(StaffPanel::cases());

it('keeps the accent ink readable on light and dark surfaces', function (StaffPanel $panel): void {
    $accent = $panel->accent();

    expect(Color::calculateContrastRatio($accent->ink, '#FFFFFF'))->toBeGreaterThanOrEqual(Color::WCAG_AA_TEXT)
        ->and(Color::calculateContrastRatio($accent->onDark, '#18181B'))->toBeGreaterThanOrEqual(Color::WCAG_AA_TEXT);
})->with(StaffPanel::cases());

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
    actingAs(panelUser(StaffPanel::Coa));

    get('/coa')->assertRedirect(ReviewQueuePage::getUrl(panel: 'coa'));
});

it('opens the TVP panel on the live feed', function (): void {
    actingAs(panelUser(StaffPanel::Tvp));

    get('/tvp')->assertRedirect(ResultFeedResource::getUrl('index', panel: 'tvp'));
});

it('keeps the dashboard as the home of the JPG and SSG panels', function (StaffPanel $panel): void {
    actingAs(panelUser($panel));

    get('/'.$panel->value)->assertOk()->assertSee('Dashboard');
})->with([StaffPanel::Jpg, StaffPanel::Ssg]);

it('keeps the dashboard reachable in the COA and TVP panels', function (StaffPanel $panel): void {
    actingAs(panelUser($panel));

    get('/'.$panel->value.'/dashboard')->assertOk();
})->with([StaffPanel::Coa, StaffPanel::Tvp]);

it('sends a COA member to the queue after signing in', function (): void {
    $user = panelUser(StaffPanel::Coa);
    Filament::setCurrentPanel('coa');

    Livewire::test(SemsLogin::class)
        ->set('data.email', $user->email)
        ->set('data.password', 'password')
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel('coa')->getUrl());

    get('/coa')->assertRedirect(ReviewQueuePage::getUrl(panel: 'coa'));
});

it('names the organisation with its logo in the sidebar', function (StaffPanel $panel): void {
    actingAs(panelUser($panel));

    get(route('filament.'.$panel->value.'.pages.panel-dashboard'))
        ->assertOk()
        ->assertSee('sems-sidebar-org', false)
        ->assertSee($panel->label().' panel')
        ->assertSee($panel->organisation().' logo')
        ->assertSee('images/brand/sems-lockup.svg', false)
        ->assertSee('images/brand/sems-lockup-dark.svg', false);
})->with(StaffPanel::cases());

it('shows the rehearsal band only while the current edition is a rehearsal edition', function (): void {
    actingAs(panelUser(StaffPanel::Coa));

    get('/coa/dashboard')->assertOk()->assertDontSee('Rehearsal edition: training data, never published');

    $rehearsal = Edition::factory()->rehearsal()->active()->create();

    get('/coa/dashboard')->assertOk()->assertSee('Rehearsal edition: training data, never published');

    Edition::factory()->real()->active()->create(['year' => $rehearsal->year + 1]);

    get('/coa/dashboard')->assertOk()->assertDontSee('Rehearsal edition: training data, never published');
});

it('sends a guest on a protected web route to the default panel login', function (): void {
    Route::middleware(['web', 'auth'])->get('probe/staff-only', fn (): string => 'staff only');

    get('/probe/staff-only')->assertRedirect(Filament::getDefaultPanel()->getLoginUrl());

    expect(Filament::getDefaultPanel()->getId())->toBe('jpg');
});
