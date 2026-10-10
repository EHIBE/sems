<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Features\Accounts\Filament\Support\RequirePasswordChange;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

abstract class FeaturePanelProvider extends PanelProvider
{
    private const string PRIMARY_COLOR = '#0B5D33';

    abstract protected function panelId(): string;

    abstract protected function panelLabel(): string;

    abstract protected function accentColor(): string;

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
        $accentColor = $this->accentColor();

        $panel
            ->id($this->panelId())
            ->path($this->panelId())
            ->login()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->strictAuthorization()
            ->brandName('TrackBase USS '.$this->panelLabel())
            ->colors(['primary' => Color::hex(self::PRIMARY_COLOR)])
            ->pages([Dashboard::class])
            ->widgets([AccountWidget::class])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): HtmlString => new HtmlString('<style>body{border-top:4px solid '.$accentColor.'}</style>'),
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
            ]);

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

        return FeaturePanelDiscovery::register($panel, Str::studly($this->panelId()));
    }
}
