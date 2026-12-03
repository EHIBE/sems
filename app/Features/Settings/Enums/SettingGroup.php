<?php

declare(strict_types=1);

namespace App\Features\Settings\Enums;

use App\Shared\Authorization\Role;
use App\Shared\Settings\SettingKey;

enum SettingGroup: string
{
    case Thresholds = 'thresholds';
    case Flags = 'flags';
    case Privacy = 'privacy';
    case Telegram = 'telegram';
    case PublicStandings = 'public_standings';
    case BrandingOrganisation = 'branding_organisation';
    case BrandingAdmin = 'branding_admin';
    case BrandingOrganizer = 'branding_organizer';
    case BrandingTabulator = 'branding_tabulator';
    case BrandingPublication = 'branding_publication';
    case BrandingRoles = 'branding_roles';

    /**
     * @return array<int, self>
     */
    public static function branding(): array
    {
        return [self::BrandingOrganisation, self::BrandingAdmin, self::BrandingOrganizer, self::BrandingTabulator, self::BrandingPublication, self::BrandingRoles];
    }

    /**
     * @return array<int, SettingKey>
     */
    public function keys(): array
    {
        return match ($this) {
            self::Thresholds => [
                SettingKey::VerificationSlaMinutes,
                SettingKey::VerificationClaimMinutes,
                SettingKey::SubmissionsEditWindowMinutes,
                SettingKey::AccountsIdleTimeoutMinutes,
                SettingKey::HealthFailedJobsThreshold,
                SettingKey::HealthReleaseLagMinutes,
                SettingKey::HealthSchedulerStaleMinutes,
            ],
            self::Flags => [
                SettingKey::FlagReverbNotifications,
                SettingKey::FlagDatabaseNotifications,
                SettingKey::FlagTelegramNotifications,
                SettingKey::FlagRehearsalVisible,
                SettingKey::FlagMaintenanceBanner,
                SettingKey::MaintenanceBannerText,
                SettingKey::FlagFrequentBackups,
            ],
            self::Privacy => [
                SettingKey::PrivacyNotice,
            ],
            self::PublicStandings => [
                SettingKey::PublicCategoryFilter,
            ],
            self::Telegram => [
                SettingKey::TelegramChatTabulator,
                SettingKey::TelegramChatOrganizer,
                SettingKey::TelegramChatPublication,
                SettingKey::TelegramChatAdmin,
            ],
            default => array_values(array_filter(SettingKey::cases(), fn (SettingKey $key): bool => self::forKey($key) === $this)),
        };
    }

    /**
     * @return array<int, Role>
     */
    public function editors(): array
    {
        return match ($this) {
            self::Thresholds, self::Flags, self::Telegram => [Role::Admin],
            self::Privacy => [Role::Organizer, Role::Admin],
            self::PublicStandings => [Role::Organizer],
            default => [Role::SuperAdmin],
        };
    }

    public static function forKey(SettingKey $key): self
    {
        if ($key->isBranding()) {
            return self::brandingGroupOf($key);
        }

        if ($key->isTelegramChat()) {
            return self::Telegram;
        }

        return match ($key) {
            SettingKey::VerificationSlaMinutes,
            SettingKey::VerificationClaimMinutes,
            SettingKey::SubmissionsEditWindowMinutes,
            SettingKey::AccountsIdleTimeoutMinutes,
            SettingKey::HealthFailedJobsThreshold,
            SettingKey::HealthReleaseLagMinutes,
            SettingKey::HealthSchedulerStaleMinutes => self::Thresholds,
            SettingKey::PrivacyNotice => self::Privacy,
            SettingKey::PublicCategoryFilter => self::PublicStandings,
            default => self::Flags,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Thresholds => 'Timeouts and thresholds',
            self::Flags => 'Feature flags',
            self::Privacy => 'Privacy notice',
            self::Telegram => 'Telegram groups',
            self::PublicStandings => 'Public standings',
            self::BrandingOrganisation => 'Organisation and public page',
            self::BrandingAdmin => 'Admin panel',
            self::BrandingOrganizer => 'Organizer panel',
            self::BrandingTabulator => 'Tabulator panel',
            self::BrandingPublication => 'Publication panel',
            self::BrandingRoles => 'Role labels',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Thresholds => 'Timeouts and alert thresholds used by the system.',
            self::Flags => 'Switch notification channels, rehearsal visibility, the maintenance banner and frequent backups on or off.',
            self::Privacy => 'Shown on the staff login page, on the first login of volunteers and judges, and in the public page footer.',
            self::Telegram => 'The Telegram group of each role that gets its staff alerts. Send /link in the group to see its chat id. Leave empty to send nothing.',
            self::PublicStandings => 'What the public page shows next to the overall standings.',
            self::BrandingOrganisation => 'The host organisation, and the title and logo of the public standings page.',
            self::BrandingRoles => 'How each role is named on staff screens, in the volunteer and judge apps and on the public page.',
            default => 'The name, description, logo and accent colours people see on this panel.',
        };
    }

    private static function brandingGroupOf(SettingKey $key): self
    {
        return match (true) {
            str_starts_with($key->value, 'branding.panel.admin.') => self::BrandingAdmin,
            str_starts_with($key->value, 'branding.panel.organizer.') => self::BrandingOrganizer,
            str_starts_with($key->value, 'branding.panel.tabulator.') => self::BrandingTabulator,
            str_starts_with($key->value, 'branding.panel.publication.') => self::BrandingPublication,
            str_starts_with($key->value, 'branding.role.') => self::BrandingRoles,
            default => self::BrandingOrganisation,
        };
    }
}
