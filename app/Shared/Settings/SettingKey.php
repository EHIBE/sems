<?php

declare(strict_types=1);

namespace App\Shared\Settings;

enum SettingKey: string
{
    case VerificationSlaMinutes = 'verification.sla_minutes';
    case VerificationClaimMinutes = 'verification.claim_minutes';
    case SubmissionsEditWindowMinutes = 'submissions.edit_window_minutes';
    case AccountsIdleTimeoutMinutes = 'accounts.idle_timeout_minutes';
    case HealthFailedJobsThreshold = 'health.failed_jobs_threshold';
    case HealthReleaseLagMinutes = 'health.release_lag_minutes';
    case HealthSchedulerStaleMinutes = 'health.scheduler_stale_minutes';
    case FlagReverbNotifications = 'flags.notifications.reverb';
    case FlagDatabaseNotifications = 'flags.notifications.database';
    case FlagRehearsalVisible = 'flags.rehearsal_visible';
    case FlagMaintenanceBanner = 'flags.maintenance_banner';
    case FlagFrequentBackups = 'flags.backup.frequent';
    case PrivacyNotice = 'privacy.notice';
    case MaintenanceBannerText = 'maintenance.banner_text';

    public function type(): SettingType
    {
        return match ($this) {
            self::VerificationSlaMinutes,
            self::VerificationClaimMinutes,
            self::SubmissionsEditWindowMinutes,
            self::AccountsIdleTimeoutMinutes,
            self::HealthFailedJobsThreshold,
            self::HealthReleaseLagMinutes,
            self::HealthSchedulerStaleMinutes => SettingType::Integer,
            self::FlagReverbNotifications,
            self::FlagDatabaseNotifications,
            self::FlagRehearsalVisible,
            self::FlagMaintenanceBanner,
            self::FlagFrequentBackups => SettingType::Boolean,
            self::PrivacyNotice,
            self::MaintenanceBannerText => SettingType::String,
        };
    }

    public function defaultValue(): int|bool|string
    {
        return match ($this) {
            self::VerificationSlaMinutes => 30,
            self::VerificationClaimMinutes => 10,
            self::SubmissionsEditWindowMinutes => 10,
            self::AccountsIdleTimeoutMinutes => 120,
            self::HealthFailedJobsThreshold => 1,
            self::HealthReleaseLagMinutes => 5,
            self::HealthSchedulerStaleMinutes => 3,
            self::FlagReverbNotifications,
            self::FlagDatabaseNotifications,
            self::FlagRehearsalVisible => true,
            self::FlagMaintenanceBanner,
            self::FlagFrequentBackups => false,
            self::PrivacyNotice,
            self::MaintenanceBannerText => '',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::VerificationSlaMinutes => 'Queue age alert (minutes)',
            self::VerificationClaimMinutes => 'COA claim expiry (minutes)',
            self::SubmissionsEditWindowMinutes => 'Volunteer edit window (minutes)',
            self::AccountsIdleTimeoutMinutes => 'Panel idle timeout (minutes)',
            self::HealthFailedJobsThreshold => 'Failed jobs alert threshold',
            self::HealthReleaseLagMinutes => 'Release lag alert (minutes)',
            self::HealthSchedulerStaleMinutes => 'Scheduler stale alert (minutes)',
            self::FlagReverbNotifications => 'Realtime notifications',
            self::FlagDatabaseNotifications => 'Database notifications',
            self::FlagRehearsalVisible => 'Show rehearsal editions',
            self::FlagMaintenanceBanner => 'Maintenance banner',
            self::FlagFrequentBackups => 'Backup every 15 minutes',
            self::PrivacyNotice => 'Privacy notice',
            self::MaintenanceBannerText => 'Maintenance banner text',
        };
    }
}
