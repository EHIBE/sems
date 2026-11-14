<?php

declare(strict_types=1);

namespace App\Shared\Settings;

use App\Shared\Authorization\Role;
use Illuminate\Contracts\Filesystem\Factory as Filesystems;
use Illuminate\Contracts\Routing\UrlGenerator;

final readonly class Branding
{
    public const string DISK = 'public';

    public const string LOGO_ROUTE = 'branding.logo';

    public const array PANELS = ['admin', 'organizer', 'tabulator', 'publication'];

    private const array LOGO_MIME_TYPES = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'];

    public function __construct(
        private SettingsReader $settings,
        private Filesystems $filesystems,
        private UrlGenerator $urls,
    ) {}

    public function organisationName(): string
    {
        return $this->text(SettingKey::BrandingOrganisationName);
    }

    public function organisationShortName(): string
    {
        return $this->text(SettingKey::BrandingOrganisationShortName);
    }

    public function organisationLocation(): string
    {
        return trim($this->settings->string(SettingKey::BrandingOrganisationLocation));
    }

    public function organisationLogoUrl(): ?string
    {
        return $this->logoUrlFor(SettingKey::BrandingOrganisationLogo);
    }

    public function organisationLogoDataUri(): ?string
    {
        $path = $this->settings->string(SettingKey::BrandingOrganisationLogo);
        $mimeType = self::LOGO_MIME_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
        $disk = $this->filesystems->disk(self::DISK);

        if ($path === '' || $mimeType === null || ! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);

        return $contents === null ? null : 'data:'.$mimeType.';base64,'.base64_encode($contents);
    }

    public function publicTitle(): string
    {
        return $this->text(SettingKey::BrandingPublicTitle);
    }

    public function publicLogoUrl(): ?string
    {
        return $this->logoUrlFor(SettingKey::BrandingPublicLogo);
    }

    public function panelLabel(string $panel): string
    {
        return $this->text(SettingKey::panel($panel, 'label'));
    }

    public function panelName(string $panel): string
    {
        return $this->text(SettingKey::panel($panel, 'name'));
    }

    public function panelDescription(string $panel): string
    {
        return $this->text(SettingKey::panel($panel, 'description'));
    }

    public function panelLogoUrl(string $panel): ?string
    {
        return $this->logoUrlFor(SettingKey::panel($panel, 'logo'));
    }

    /**
     * @return array{accent: string, ink: string, dark_ink: string, dark_tint: string}
     */
    public function panelAccent(string $panel): array
    {
        return [
            'accent' => $this->settings->string(SettingKey::panel($panel, 'accent')),
            'ink' => $this->settings->string(SettingKey::panel($panel, 'accent_ink')),
            'dark_ink' => $this->settings->string(SettingKey::panel($panel, 'accent_dark_ink')),
            'dark_tint' => $this->settings->string(SettingKey::panel($panel, 'accent_dark_tint')),
        ];
    }

    public function roleLabel(Role $role): string
    {
        return $this->text(SettingKey::roleLabel($role->value));
    }

    /**
     * @return array{organisation: array{name: string, short_name: string, location: string, logo_url: string|null}, public: array{title: string, logo_url: string|null}, panels: array<string, array{label: string, name: string, description: string, logo_url: string|null}>, roles: array<string, string>}
     */
    public function publicData(): array
    {
        $panels = [];

        foreach (self::PANELS as $panel) {
            $panels[$panel] = [
                'label' => $this->panelLabel($panel),
                'name' => $this->panelName($panel),
                'description' => $this->panelDescription($panel),
                'logo_url' => $this->panelLogoUrl($panel),
            ];
        }

        $roles = [];

        foreach (Role::cases() as $role) {
            $roles[$role->value] = $this->roleLabel($role);
        }

        return [
            'organisation' => [
                'name' => $this->organisationName(),
                'short_name' => $this->organisationShortName(),
                'location' => $this->organisationLocation(),
                'logo_url' => $this->organisationLogoUrl(),
            ],
            'public' => ['title' => $this->publicTitle(), 'logo_url' => $this->publicLogoUrl()],
            'panels' => $panels,
            'roles' => $roles,
        ];
    }

    private function text(SettingKey $key): string
    {
        $value = trim($this->settings->string($key));

        return $value === '' ? (string) $key->defaultValue() : $value;
    }

    public function logoUrlFor(SettingKey $key): ?string
    {
        $path = $this->settings->string($key);

        if ($path === '' || ! $this->filesystems->disk(self::DISK)->exists($path)) {
            return null;
        }

        return $this->urls->route(self::LOGO_ROUTE, ['file' => basename($path)]);
    }
}
