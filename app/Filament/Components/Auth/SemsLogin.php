<?php

declare(strict_types=1);

namespace App\Filament\Components\Auth;

use App\Features\Accounts\Models\User;
use App\Filament\Components\Panel\StaffPanel;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\QueryException;

final class SemsLogin extends Login
{
    protected string $view = 'filament.auth.login';

    protected Width|string|null $maxWidth = Width::FourExtraLarge;

    private SettingsReader $settings;

    public function boot(SettingsReader $settings): void
    {
        $this->settings = $settings;
    }

    protected function isUserAllowedToAccessPanel(Authenticatable $user): bool
    {
        return $user instanceof User && $user->isActive() && StaffPanel::forRole($user->role) instanceof StaffPanel;
    }

    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return parent::getHeading();
        }

        return 'Sign in to SEMS '.$this->staffPanel()->label();
    }

    /**
     * @return array{staffPanel: StaffPanel, privacyNotice: string}
     */
    protected function getViewData(): array
    {
        return [
            'staffPanel' => $this->staffPanel(),
            'privacyNotice' => $this->privacyNotice(),
        ];
    }

    private function staffPanel(): StaffPanel
    {
        return StaffPanel::from(Filament::getCurrentOrDefaultPanel()?->getId() ?? '');
    }

    private function privacyNotice(): string
    {
        try {
            return trim($this->settings->string(SettingKey::PrivacyNotice));
        } catch (QueryException $queryException) {
            report($queryException);

            return '';
        }
    }
}
