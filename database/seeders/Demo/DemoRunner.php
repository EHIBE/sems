<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use App\Shared\Support\ScenarioClock;
use Carbon\CarbonImmutable;

final readonly class DemoRunner
{
    public function __construct(
        private DemoAccounts $accounts,
        private DemoSchedule $schedule,
        private DemoHistory $history,
        private UpdateSettingAction $updateSetting,
        private SettingsReader $settings,
    ) {}

    public function seed(ScenarioClock $clock, DemoCalendar $calendar, DemoCredentials $credentials, CarbonImmutable $now): bool
    {
        $cast = $this->accounts->create($credentials);
        $world = $this->schedule->build($cast, $calendar, $credentials);
        $noticeWasSeeded = $this->seedPrivacyNotice($cast);
        $this->history->play($world, $clock, $now);

        return $noticeWasSeeded;
    }

    private function seedPrivacyNotice(DemoCast $cast): bool
    {
        if (trim($this->settings->string(SettingKey::PrivacyNotice)) !== '') {
            return false;
        }

        $this->updateSetting->execute(new UpdateSettingData(SettingKey::PrivacyNotice, DemoScenario::PRIVACY_NOTICE), $cast->organizer);

        return true;
    }
}
