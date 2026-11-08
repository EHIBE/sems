<?php

declare(strict_types=1);

namespace App\Shared\Settings;

use App\Shared\Authorization\Role;

final class BrandingLabel
{
    public static function admin(): string
    {
        return self::branding()->panelLabel('admin');
    }

    public static function organizer(): string
    {
        return self::branding()->panelLabel('organizer');
    }

    public static function tabulator(): string
    {
        return self::branding()->panelLabel('tabulator');
    }

    public static function publication(): string
    {
        return self::branding()->panelLabel('publication');
    }

    public static function panel(string $panel): string
    {
        return self::branding()->panelLabel($panel);
    }

    public static function role(Role $role): string
    {
        return self::branding()->roleLabel($role);
    }

    private static function branding(): Branding
    {
        return resolve(Branding::class);
    }
}
