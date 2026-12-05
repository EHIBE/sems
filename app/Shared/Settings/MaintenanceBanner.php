<?php

declare(strict_types=1);

namespace App\Shared\Settings;

final readonly class MaintenanceBanner
{
    public function __construct(private SettingsReader $settings) {}

    public function text(): string
    {
        if (! $this->settings->boolean(SettingKey::FlagMaintenanceBanner)) {
            return '';
        }

        return trim($this->settings->string(SettingKey::MaintenanceBannerText));
    }
}
