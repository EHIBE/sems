<?php

declare(strict_types=1);

namespace Database\Seeders\Schedule;

use App\Features\Accounts\Models\User;
use App\Features\Directory\Models\Category;
use App\Features\Directory\Models\Team;
use App\Features\Directory\Models\Venue;
use App\Features\Editions\Actions\ActivateEditionAction;
use App\Features\Editions\Actions\SaveEditionAction;
use App\Features\Editions\Actions\SaveTieBreakRulesAction;
use App\Features\Editions\DTOs\SaveEditionData;
use App\Features\Editions\DTOs\SaveTieBreakRulesData;
use App\Features\Editions\DTOs\TieBreakRuleData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Enums\EditionStatus;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Editions\Models\Edition;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\Actions\SaveSegmentsAction;
use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\DTOs\SaveSegmentsData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\DTOs\SegmentInputData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Support\SegmentTemplate;
use App\Features\Judging\Actions\CreateJudgingSetupAction;
use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use Carbon\CarbonImmutable;

/**
 * @phpstan-type Slot array{0: string, 1: string, 2: string|null, 3: string|null, 4: string|null}
 * @phpstan-type EventRow array{name: string, category: string, tier: string|null, judging: string|null, format: string, seeding: list<string>, sessions: list<Slot>, rounds: list<Slot|null>, matchups: list<string|null>}
 * @phpstan-type Report array{events: int, sessions: int, rounds: int}
 */
final readonly class ScheduleLoader
{
    private const int SCALE_MAX_THOUSANDTHS = 100000;

    private const int SCALE_STEP_THOUSANDTHS = 500;

    public function __construct(
        private SaveEditionAction $saveEdition,
        private SaveTieBreakRulesAction $saveTieBreakRules,
        private ActivateEditionAction $activateEdition,
        private SaveEventAction $saveEvent,
        private SaveSessionAction $saveSession,
        private SavePointsTableAction $savePointsTable,
        private SaveSegmentsAction $saveSegments,
        private GenerateBracketAction $generateBracket,
        private SaveRoundAction $saveRound,
        private CreateJudgingSetupAction $createJudgingSetup,
        private SaveJudgingSetupAction $saveJudgingSetup,
    ) {}

    /**
     * @return Report|null Null when the edition is already seeded
     */
    public function load(): ?array
    {
        $organizer = $this->organizer();

        if (Edition::query()->where('kind', EditionKind::Real->value)->where('name', ScheduleData::EDITION_NAME)->exists()) {
            return null;
        }

        $this->assertNoOpenRealEdition();

        $this->assertTeams();
        $categories = $this->categoryIds();
        $venues = $this->venueIds();
        $editionId = $this->createEdition($organizer);
        $report = ['events' => 0, 'sessions' => 0, 'rounds' => 0];

        $eventIds = [];

        foreach (ScheduleData::EVENTS as $row) {
            $eventIds[$row['name']] = $this->saveEvent->execute($organizer, $this->eventData($editionId, $categories, $row))->id;
        }

        $pageantIds = [];

        foreach (ScheduleData::PAGEANTS as $name) {
            $pageantIds[$name] = $this->saveEvent->execute($organizer, $this->pageantData($editionId, $categories, $name))->id;
        }

        $segmentIds = [];

        foreach ($pageantIds as $name => $pageantId) {
            $segmentIds[$name] = $this->saveSegments->execute($organizer, new SaveSegmentsData($pageantId, $this->segmentInputs()));
        }

        $entries = $this->entryIds([...array_values($eventIds), ...array_values($pageantIds), ...array_merge(...array_values($segmentIds))]);

        foreach (ScheduleData::EVENTS as $row) {
            $eventId = $eventIds[$row['name']];
            $counts = $this->fillEvent($organizer, $editionId, $eventId, $row, $entries[$eventId], $venues);
            $report['sessions'] += $counts[0];
            $report['rounds'] += $counts[1];
            $report['events']++;
        }

        foreach ($pageantIds as $name => $pageantId) {
            $this->savePoints($organizer, $pageantId, 'hiyas');
            $report['events']++;

            foreach ($segmentIds[$name] as $index => $segmentId) {
                $report['rounds'] += $this->fillSegment($organizer, $editionId, $segmentId, $index, $entries[$segmentId], $venues);
                $report['events']++;
            }
        }

        return $report;
    }

    private function organizer(): ActorData
    {
        $organizer = User::query()->where('role', Role::Organizer->value)->where('active', true)->orderBy('id')->first();

        return $organizer instanceof User ? $organizer->toActorData() : throw ScheduleRefusedException::noOrganizer();
    }

    private function assertNoOpenRealEdition(): void
    {
        $open = Edition::query()
            ->where('kind', EditionKind::Real->value)
            ->where('status', '!=', EditionStatus::Closed->value)
            ->first(['name']);

        if ($open instanceof Edition) {
            throw ScheduleRefusedException::conflictingEdition($open->name);
        }
    }

    private function createEdition(ActorData $organizer): int
    {
        $edition = $this->saveEdition->execute($organizer, new SaveEditionData(
            null,
            ScheduleData::EDITION_NAME,
            ScheduleData::EDITION_YEAR,
            CarbonImmutable::parse(ScheduleData::FIRST_DAY),
            CarbonImmutable::parse(ScheduleData::LAST_DAY),
            ScheduleData::RELEASE_DELAY_MINUTES,
            EditionKind::Real,
        ));

        $this->activateEdition->execute($organizer, $edition->id);
        $this->saveTieBreakRules->execute($organizer, new SaveTieBreakRulesData($edition->id, [
            new TieBreakRuleData(1, TieRuleType::TotalPoints),
            new TieBreakRuleData(2, TieRuleType::Manual),
        ]));

        return $edition->id;
    }

    /**
     * @param  array<string, int>  $categories
     * @param  EventRow  $row
     */
    private function eventData(int $editionId, array $categories, array $row): SaveEventData
    {
        $isJudged = $row['judging'] !== null;

        return new SaveEventData(
            id: null,
            editionId: $editionId,
            categoryId: $categories[$row['category']],
            name: $row['name'],
            scoringFormat: $isJudged ? ScoringFormat::Rubric : ScoringFormat::RankPoints,
            isScored: $row['tier'] !== null,
            isJudged: $isJudged,
            tiePolicy: TiePolicy::Average,
            forfeitPolicy: ForfeitPolicy::CloseGap,
            roundRule: $isJudged ? RoundRule::LastRoundOnly : RoundRule::None,
            releaseDelayOverride: null,
            competitionFormat: CompetitionFormat::from($row['format']),
        );
    }

    /**
     * @param  array<string, int>  $categories
     */
    private function pageantData(int $editionId, array $categories, string $name): SaveEventData
    {
        return new SaveEventData(
            id: null,
            editionId: $editionId,
            categoryId: $categories['socio-cultural'],
            name: $name,
            scoringFormat: ScoringFormat::RankPoints,
            isScored: true,
            isJudged: false,
            tiePolicy: TiePolicy::Average,
            forfeitPolicy: ForfeitPolicy::CloseGap,
            roundRule: RoundRule::None,
            releaseDelayOverride: null,
            isPageant: true,
        );
    }

    /**
     * @return list<SegmentInputData>
     */
    private function segmentInputs(): array
    {
        return array_map(
            static fn (array $segment): SegmentInputData => new SegmentInputData(null, $segment['label'], (int) round((float) $segment['weight'] * 100), $segment['is_judged']),
            SegmentTemplate::hiyas2026(),
        );
    }

    /**
     * @param  EventRow  $row
     * @param  array<string, int>  $entryIds  Entry ids of the event keyed by team code
     * @param  array<string, int>  $venues
     * @return array{int, int} The sessions and the rounds written
     */
    private function fillEvent(ActorData $organizer, int $editionId, int $eventId, array $row, array $entryIds, array $venues): array
    {
        if ($row['tier'] !== null) {
            $this->savePoints($organizer, $eventId, $row['tier']);
        }

        foreach ($row['sessions'] as $session) {
            $this->saveSessionSlot($organizer, $eventId, $session, $venues);
        }

        $rounds = $this->saveRounds($organizer, $eventId, $row, $entryIds, $venues);

        if ($row['judging'] !== null) {
            $this->setUpJudging($organizer, $editionId, $eventId, $row['judging'], $row['category'] === 'socio-cultural' || $row['category'] === 'academic' ? JudgeMethod::RankSum : JudgeMethod::Average);
        }

        return [count($row['sessions']), $rounds];
    }

    /**
     * @param  array<string, int>  $entryIds
     * @param  array<string, int>  $venues
     */
    private function fillSegment(ActorData $organizer, int $editionId, int $segmentId, int $index, array $entryIds, array $venues): int
    {
        $segment = SegmentTemplate::hiyas2026()[$index];
        $criteria = ScheduleData::SEGMENT_CRITERIA[$segment['label']] ?? null;

        if ($criteria === null) {
            return 0;
        }

        $slot = ScheduleData::SEGMENT_SLOTS[$segment['label']] ?? null;
        $this->saveRound->execute($organizer, $this->roundData($segmentId, $segment['label'], 1, RoundKind::Judged, RoundFormat::Ranked, $this->performanceOrder($entryIds), $slot, $venues));
        $this->setUpJudging($organizer, $editionId, $segmentId, $criteria, JudgeMethod::Average);

        return 1;
    }

    private function savePoints(ActorData $organizer, int $eventId, string $tier): void
    {
        $rows = [];

        foreach (ScheduleData::TIERS[$tier] as $index => $tenths) {
            $rows[] = new PointsRowData($index + 1, $tenths);
        }

        $this->savePointsTable->execute($organizer, new SavePointsTableData($eventId, $rows));
    }

    /**
     * @param  Slot  $session
     * @param  array<string, int>  $venues
     */
    private function saveSessionSlot(ActorData $organizer, int $eventId, array $session, array $venues): void
    {
        [$day, $start, $end, $venue, $label] = $session;

        $this->saveSession->execute($organizer, new SaveSessionData(
            id: null,
            eventId: $eventId,
            venueId: $venue === null ? null : $venues[$venue],
            startsAt: $this->utc(ScheduleData::DAYS[$day], $start),
            endsAt: $end === null ? null : $this->utc(ScheduleData::DAYS[$day], $end),
            label: $label,
            dayNumber: $day,
        ));
    }

    /**
     * @param  EventRow  $row
     * @param  array<string, int>  $entryIds
     * @param  array<string, int>  $venues
     */
    private function saveRounds(ActorData $organizer, int $eventId, array $row, array $entryIds, array $venues): int
    {
        if ($row['format'] !== CompetitionFormat::FinalRankingOnly->value) {
            return $this->saveBracketRounds($organizer, $eventId, $row, $entryIds, $venues);
        }

        $isJudged = $row['judging'] !== null;
        $order = $isJudged ? $this->performanceOrder($entryIds) : [];

        foreach ($row['rounds'] as $index => $slot) {
            $this->saveRound->execute($organizer, $this->roundData(
                $eventId,
                $slot[4] ?? 'Final ranking',
                $index + 1,
                $isJudged ? RoundKind::Judged : RoundKind::Informational,
                RoundFormat::Ranked,
                $order,
                $slot,
                $venues,
            ));
        }

        return count($row['rounds']);
    }

    /**
     * @param  EventRow  $row
     * @param  array<string, int>  $entryIds
     * @param  array<string, int>  $venues
     */
    private function saveBracketRounds(ActorData $organizer, int $eventId, array $row, array $entryIds, array $venues): int
    {
        $seeding = array_map(static fn (string $code): int => $entryIds[$code], $row['seeding']);
        $planned = $this->generateBracket->execute($organizer, new GenerateBracketData($eventId, $seeding, false));

        if (count($planned) !== count($row['rounds'])) {
            throw ScheduleRefusedException::unplannedMatch($row['name'], count($planned), count($row['rounds']));
        }

        $scheduled = 0;

        foreach ($planned as $index => $round) {
            $slot = $row['rounds'][$index];

            if ($slot === null) {
                continue;
            }

            $this->saveRound->execute($organizer, $this->plannedData($round, $slot, $venues));
            $scheduled++;
        }

        return $scheduled;
    }

    /**
     * @param  Slot  $slot
     * @param  array<string, int>  $venues
     */
    private function plannedData(RoundData $round, array $slot, array $venues): SaveRoundData
    {
        [$day, $start, $end, $venue] = $slot;

        return new SaveRoundData(
            id: $round->id,
            eventId: $round->eventId,
            name: $round->name,
            sequence: $round->sequence,
            kind: $round->kind,
            entryOrder: array_values($round->entryOrder),
            format: $round->format,
            venueId: $venue === null ? null : $venues[$venue],
            startsAt: $this->utc(ScheduleData::DAYS[$day], $start),
            endsAt: $end === null ? null : $this->utc(ScheduleData::DAYS[$day], $end),
            dayNumber: $day,
            sides: $round->sides,
        );
    }

    /**
     * @param  list<int>  $entryOrder
     * @param  Slot|array{0: string, 1: string, 2: string|null, 3: string|null}|null  $slot
     * @param  array<string, int>  $venues
     */
    private function roundData(int $eventId, string $name, int $sequence, RoundKind $kind, RoundFormat $format, array $entryOrder, ?array $slot, array $venues): SaveRoundData
    {
        if ($slot === null) {
            return new SaveRoundData(null, $eventId, $name, $sequence, $kind, $entryOrder, $format);
        }

        [$day, $start, $end, $venue] = $slot;

        return new SaveRoundData(
            id: null,
            eventId: $eventId,
            name: $name,
            sequence: $sequence,
            kind: $kind,
            entryOrder: $entryOrder,
            format: $format,
            venueId: $venue === null ? null : $venues[$venue],
            startsAt: $this->utc(ScheduleData::DAYS[$day], $start),
            endsAt: $end === null ? null : $this->utc(ScheduleData::DAYS[$day], $end),
            dayNumber: $day,
        );
    }

    private function setUpJudging(ActorData $organizer, int $editionId, int $eventId, string $criteria, JudgeMethod $method): void
    {
        $this->createJudgingSetup->execute(ActorData::system(), $editionId, $eventId);

        $this->saveJudgingSetup->execute($organizer, new SaveJudgingSetupData(
            $eventId,
            $method,
            new ScaleData(0, self::SCALE_MAX_THOUSANDTHS, self::SCALE_STEP_THOUSANDTHS),
            array_map(
                static fn (array $criterion): CriterionInputData => new CriterionInputData(null, $criterion['name'], $criterion['weightHundredths']),
                ScheduleData::CRITERIA[$criteria],
            ),
        ));
    }

    /**
     * @param  array<string, int>  $entryIds
     * @return list<int>
     */
    private function performanceOrder(array $entryIds): array
    {
        return array_map(static fn (string $code): int => $entryIds[$code], ScheduleData::TEAM_ORDER);
    }

    /**
     * @param  list<int>  $eventIds
     * @return array<int, array<string, int>>
     */
    private function entryIds(array $eventIds): array
    {
        $codes = [];

        foreach (Team::query()->get(['id', 'code']) as $team) {
            $codes[$team->id] = $team->code;
        }

        $entries = [];

        foreach (EventEntry::query()->whereIn('event_id', $eventIds)->get(['id', 'event_id', 'team_id']) as $entry) {
            $entries[$entry->event_id][$codes[$entry->team_id]] = $entry->id;
        }

        return $entries;
    }

    private function assertTeams(): void
    {
        $codes = Team::query()->get(['code'])->map(static fn (Team $team): string => $team->code)->all();

        if (array_diff(ScheduleData::TEAM_ORDER, $codes) !== []) {
            throw ScheduleRefusedException::referenceDataMissing('the five teams');
        }
    }

    /**
     * @return array<string, int>
     */
    private function categoryIds(): array
    {
        $ids = [];

        foreach (Category::query()->get(['id', 'slug']) as $category) {
            $ids[$category->slug] = $category->id;
        }

        if (array_diff(array_unique(array_column(ScheduleData::EVENTS, 'category')), array_keys($ids)) !== []) {
            throw ScheduleRefusedException::referenceDataMissing('the categories');
        }

        return $ids;
    }

    /**
     * @return array<string, int>
     */
    private function venueIds(): array
    {
        $ids = [];

        foreach (Venue::query()->get(['id', 'name']) as $venue) {
            $ids[$venue->name] = $venue->id;
        }

        $wanted = array_column(ScheduleData::SEGMENT_SLOTS, 3);

        foreach (ScheduleData::EVENTS as $row) {
            foreach ([...$row['sessions'], ...array_filter($row['rounds'], static fn (?array $slot): bool => $slot !== null)] as $slot) {
                $wanted[] = $slot[3];
            }
        }

        $missing = array_diff(array_filter($wanted, static fn (?string $venue): bool => $venue !== null), array_keys($ids));

        return $missing === [] ? $ids : throw ScheduleRefusedException::referenceDataMissing('the venues');
    }

    private function utc(string $date, string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($date.' '.$time, ScheduleData::TIMEZONE)->utc();
    }
}
