<?php

declare(strict_types=1);

namespace App\Filament\Components\Panel;

use App\Shared\Authorization\Role;
use App\Shared\Settings\Branding;

enum StaffPanel: string
{
    case Admin = 'admin';
    case Organizer = 'organizer';
    case Tabulator = 'tabulator';
    case Publication = 'publication';

    public static function forRole(Role $role): ?self
    {
        return self::tryFrom($role->panelId() ?? '');
    }

    public function homeUrl(): string
    {
        return url($this->value);
    }

    public function label(): string
    {
        return $this->branding()->panelLabel($this->value);
    }

    public function organisation(): string
    {
        return $this->branding()->panelName($this->value);
    }

    public function purpose(): string
    {
        return $this->branding()->panelDescription($this->value);
    }

    public function logoUrl(): ?string
    {
        return $this->branding()->panelLogoUrl($this->value);
    }

    public function accent(): PanelAccent
    {
        $accent = $this->branding()->panelAccent($this->value);

        return new PanelAccent($accent['accent'], $accent['ink'], $accent['dark_ink'], $accent['dark_tint']);
    }

    private function branding(): Branding
    {
        return resolve(Branding::class);
    }
}
