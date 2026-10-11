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
                SettingKey::FlagRehearsalVisible,
                SettingKey::FlagMaintenanceBanner,
                SettingKey::MaintenanceBannerText,
                SettingKey::FlagFrequentBackups,
            ],
            self::Privacy => [
                SettingKey::PrivacyNotice,
            ],
        };
    }

    /**
     * @return array<int, Role>
     */
    public function editors(): array
    {
        return match ($this) {
            self::Thresholds, self::Flags => [Role::JpgAdmin],
            self::Privacy => [Role::SsgOfficer, Role::JpgAdmin],
        };
    }

    public static function forKey(SettingKey $key): self
    {
        return match ($key) {
            SettingKey::VerificationSlaMinutes,
            SettingKey::VerificationClaimMinutes,
            SettingKey::SubmissionsEditWindowMinutes,
            SettingKey::AccountsIdleTimeoutMinutes,
            SettingKey::HealthFailedJobsThreshold,
            SettingKey::HealthReleaseLagMinutes,
            SettingKey::HealthSchedulerStaleMinutes => self::Thresholds,
            SettingKey::FlagReverbNotifications,
            SettingKey::FlagDatabaseNotifications,
            SettingKey::FlagRehearsalVisible,
            SettingKey::FlagMaintenanceBanner,
            SettingKey::MaintenanceBannerText,
            SettingKey::FlagFrequentBackups => self::Flags,
            SettingKey::PrivacyNotice => self::Privacy,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Thresholds => 'Timeouts and thresholds',
            self::Flags => 'Feature flags',
            self::Privacy => 'Privacy notice',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Thresholds => 'Timeouts and alert thresholds used by the system.',
            self::Flags => 'Switch notification channels, rehearsal visibility, the maintenance banner and frequent backups on or off.',
            self::Privacy => 'Shown on the staff login page, on the first login of volunteers and judges, and in the public page footer.',
        };
    }
}
