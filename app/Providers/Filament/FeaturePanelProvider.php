<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Filament\Components\Auth\EndIdlePanelSession;
use App\Filament\Components\Auth\RequirePasswordChange;
use App\Filament\Components\Auth\SemsLogin;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Settings\MaintenanceBanner;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

abstract class FeaturePanelProvider extends PanelProvider
{
    public const array PRIMARY_PALETTE = [
        50 => '#EEF6F1',
        100 => '#D5EBDD',
        200 => '#ABD5BB',
        300 => '#78B992',
        400 => '#4CA073',
        500 => '#1E7A49',
        600 => '#0B5D33',
        700 => '#094E2B',
        800 => '#073F23',
        900 => '#05321C',
        950 => '#031F11',
    ];

    abstract protected function staffPanel(): StaffPanel;

    protected function topbarComponent(): ?string
    {
        return null;
    }

    protected function isDefaultPanel(): bool
    {
        return false;
    }

    public function panel(Panel $panel): Panel
    {
        $staffPanel = $this->staffPanel();

        $panel
            ->id($staffPanel->value)
            ->path($staffPanel->value)
            ->login(SemsLogin::class)
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->strictAuthorization()
            ->brandName(fn (): string => 'SEMS '.$staffPanel->label())
            ->colors(['primary' => self::PRIMARY_PALETTE])
            ->brandLogo(fn (): string => asset('images/brand/sems-lockup.svg'))
            ->darkModeBrandLogo(fn (): string => asset('images/brand/sems-lockup-dark.svg'))
            ->brandLogoHeight('2rem')
            ->favicon(fn (): string => asset('favicon.svg').'?v=3')
            ->viteTheme('resources/css/filament/panel/theme.css')
            ->navigationGroups(array_map(NavigationGroup::fromEnum(...), PanelNavigationGroup::cases()))
            ->sidebarCollapsibleOnDesktop()
            ->pages([PanelDashboard::class])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<style>'.$staffPanel->accent()->variables().'</style>'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn (CurrentEdition $editions): string => view('filament.panel.band', [
                    'staffPanel' => $staffPanel,
                    'edition' => $editions->resolve(),
                    'homeUrl' => Filament::getHomeUrl() ?? url($staffPanel->value),
                ])->render(),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_AFTER,
                fn (CurrentEdition $editions): string => $editions->resolve()?->isRehearsal() === true
                    ? view('filament.panel.rehearsal-band')->render()
                    : '',
            )
            ->renderHook(
                PanelsRenderHook::BODY_START,
                fn (MaintenanceBanner $banner): string => view('filament.panel.maintenance-band', ['text' => $banner->text()])->render(),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                RequirePasswordChange::class,
            ])
            ->authMiddleware([EndIdlePanelSession::class], isPersistent: true);

        if (PanelLanding::tryFrom($staffPanel->value) instanceof PanelLanding) {
            $panel->authenticatedRoutes(static function (): void {
                Route::get('/', RedirectToLandingPage::class)->name('home');
            });
        }

        $topbarComponent = $this->topbarComponent();

        if ($topbarComponent !== null) {
            $panel->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('@livewire($component)', ['component' => $topbarComponent]),
            );
        }

        if ($this->isDefaultPanel()) {
            $panel->default();
        }

        $folder = Str::studly($staffPanel->value);
        $namespace = 'App\\Filament\\'.$folder;

        return $panel
            ->discoverResources(in: app_path('Filament/'.$folder.'/Resources'), for: $namespace.'\\Resources')
            ->discoverPages(in: app_path('Filament/'.$folder.'/Pages'), for: $namespace.'\\Pages')
            ->discoverWidgets(in: app_path('Filament/'.$folder.'/Widgets'), for: $namespace.'\\Widgets')
            ->discoverLivewireComponents(in: app_path('Filament/'.$folder.'/Livewire'), for: $namespace.'\\Livewire');
    }
}
