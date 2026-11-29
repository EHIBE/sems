<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\DTOs\AwardData;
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
        private SaveAwardAction $saveAward,
    ) {}

    public function seed(ScenarioClock $clock, DemoCalendar $calendar, DemoCredentials $credentials, CarbonImmutable $now): bool
    {
        $cast = $this->accounts->create($credentials);
        $world = $this->schedule->build($cast, $calendar, $credentials);
        $noticeWasSeeded = $this->seedPrivacyNotice($cast);
        $this->seedAwards($world, $cast);
        $this->history->play($world, $clock, $now);

        return $noticeWasSeeded;
    }

    private function seedAwards(DemoWorld $world, DemoCast $cast): void
    {
        foreach (DemoScenario::AWARDS as [$event, $title, $pointsTenths]) {
            $this->saveAward->execute($cast->organizer, new AwardData($world->editionId, $world->event($event)->eventId, $title, $pointsTenths));
        }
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
