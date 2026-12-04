<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Support\SegmentRules;
use App\Features\Settings\Actions\UpdateSettingAction;
use App\Features\Settings\DTOs\UpdateSettingData;
use App\Features\Standings\Actions\ApproveDeductionReportAction;
use App\Features\Standings\Actions\FileDeductionReportAction;
use App\Features\Standings\Actions\SaveAwardAction;
use App\Features\Standings\DTOs\AwardData;
use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\ReportDirection;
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
        private EventCatalog $catalog,
        private FileDeductionReportAction $fileDeductionReport,
        private ApproveDeductionReportAction $approveReport,
        private DemoCoverage $coverage,
    ) {}

    public function seed(ScenarioClock $clock, DemoCalendar $calendar, DemoCredentials $credentials, CarbonImmutable $now): bool
    {
        $cast = $this->accounts->create($credentials);
        $world = $this->schedule->build($cast, $calendar, $credentials);
        $noticeWasSeeded = $this->seedPrivacyNotice($cast);
        $this->seedAwards($world, $cast);
        $this->history->play($world, $clock, $now);
        $this->seedCategoryDeductionAndWow($world, $cast, $now);
        $this->coverage->seed($world);

        return $noticeWasSeeded;
    }

    private function seedCategoryDeductionAndWow(DemoWorld $world, DemoCast $cast, CarbonImmutable $now): void
    {
        $event = $this->catalog->find($world->event(DemoScenario::CATEGORY_DEDUCTION_EVENT)->eventId);
        $entries = $event instanceof EventData ? $this->catalog->entries($event->id) : [];

        if (! $event instanceof EventData || $entries === []) {
            return;
        }

        $this->fileDeductionReport->execute($cast->organizer, new DeductionReportData(
            editionId: $world->editionId,
            eventId: null,
            teamId: $entries[0]->teamId,
            roundId: null,
            pointsTenths: DemoScenario::CATEGORY_DEDUCTION_TENTHS,
            guidelineArticle: 'Socio-Cultural Guidelines',
            note: 'Demo: the delegation arrived after the call time for the Socio-Cultural events of the day.',
            occurredAt: $now->subHour(),
            photos: [$this->photo()],
            categoryId: $event->categoryId,
        ));

        $teamIds = [];

        foreach ($this->catalog->entriesForEvents(array_map(static fn (EventData $scored): int => $scored->id, $this->catalog->forEdition($world->editionId))) as $eventEntries) {
            foreach ($eventEntries as $entry) {
                $teamIds[$entry->teamId] = true;
            }
        }

        foreach (array_keys($teamIds) as $teamId) {
            $report = $this->fileDeductionReport->execute($cast->organizer, new DeductionReportData(
                editionId: $world->editionId,
                eventId: null,
                teamId: $teamId,
                roundId: null,
                pointsTenths: DemoScenario::WOW_TENTHS,
                guidelineArticle: DemoScenario::WOW_TITLE,
                note: 'Demo: the delegation earned its WOW cleanliness hearts for the day.',
                occurredAt: $now->subMinutes(5),
                direction: ReportDirection::Addition,
            ));

            $this->approveReport->execute($cast->tabulator(), $world->editionId, $report->id);
        }
    }

    private function photo(): string
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagejpeg($image);

        return (string) ob_get_clean();
    }

    private function seedAwards(DemoWorld $world, DemoCast $cast): void
    {
        foreach (DemoScenario::AWARDS as [$event, $title, $pointsTenths, $placePoints, $segments]) {
            $weights = [];

            foreach ($segments as $label => $weight) {
                $weights[$world->event($event.SegmentRules::NAME_SEPARATOR.$label)->eventId] = $weight;
            }

            $eventId = $event === null ? null : $world->event($event)->eventId;
            $this->saveAward->execute($cast->organizer, new AwardData($world->editionId, $eventId, $title, $pointsTenths, $placePoints, $weights));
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
