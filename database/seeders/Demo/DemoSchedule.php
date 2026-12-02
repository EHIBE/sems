<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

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
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Actions\AssignVolunteersAction;
use App\Features\Events\Actions\CopyVolunteersToSegmentsAction;
use App\Features\Events\Actions\SaveEventAction;
use App\Features\Events\Actions\SavePointsTableAction;
use App\Features\Events\Actions\SaveSegmentsAction;
use App\Features\Events\Actions\SaveSessionAction;
use App\Features\Events\DTOs\AssignVolunteersData;
use App\Features\Events\DTOs\CopyVolunteersData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\PointsRowData;
use App\Features\Events\DTOs\SaveEventData;
use App\Features\Events\DTOs\SavePointsTableData;
use App\Features\Events\DTOs\SaveSegmentsData;
use App\Features\Events\DTOs\SaveSessionData;
use App\Features\Events\DTOs\SegmentInputData;
use App\Features\Events\DTOs\VolunteerInputData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Events\Models\EventEntry;
use App\Features\Events\Support\SegmentRules;
use App\Features\Judging\Actions\AssignJudgeAction;
use App\Features\Judging\Actions\CopyJudgesToSegmentsAction;
use App\Features\Judging\Actions\CreateJudgingSetupAction;
use App\Features\Judging\Actions\SaveJudgingSetupAction;
use App\Features\Judging\DTOs\AssignJudgeData;
use App\Features\Judging\DTOs\CopyJudgesData;
use App\Features\Judging\DTOs\CriterionInputData;
use App\Features\Judging\DTOs\SaveJudgingSetupData;
use App\Features\Judging\DTOs\ScaleData;
use App\Features\Scoring\Actions\GenerateBracketAction;
use App\Features\Scoring\Actions\SaveRoundAction;
use App\Features\Scoring\DTOs\GenerateBracketData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\DTOs\RoundSideData;
use App\Features\Scoring\DTOs\SaveRoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Enums\SideOutcome;
use App\Shared\Authorization\ActorData;
use RuntimeException;

final readonly class DemoSchedule
{
    private const int SCALE_MIN_THOUSANDTHS = 0;

    private const int SCALE_MAX_THOUSANDTHS = 100000;

    private const int SCALE_STEP_THOUSANDTHS = 500;

    private const array ORDINALS = ['One', 'Two', 'Three', 'Four', 'Five'];

    public function __construct(
        private SaveEditionAction $saveEdition,
        private SaveTieBreakRulesAction $saveTieBreakRules,
        private ActivateEditionAction $activateEdition,
        private SaveEventAction $saveEvent,
        private SaveSessionAction $saveSession,
        private SavePointsTableAction $savePointsTable,
        private AssignVolunteersAction $assignVolunteers,
        private SaveRoundAction $saveRound,
        private GenerateBracketAction $bracketGenerator,
        private CreateJudgingSetupAction $createJudgingSetup,
        private SaveJudgingSetupAction $saveJudgingSetup,
        private AssignJudgeAction $assignJudge,
        private SaveSegmentsAction $saveSegments,
        private CopyVolunteersToSegmentsAction $copyVolunteers,
        private CopyJudgesToSegmentsAction $copyJudges,
    ) {}

    public function build(DemoCast $cast, DemoCalendar $calendar, DemoCredentials $credentials): DemoWorld
    {
        $editionId = $this->edition($cast->organizer, $calendar);
        $this->activateEdition->execute($cast->organizer, $editionId);
        $events = [];

        $specs = DemoScenario::events();

        foreach ($specs as $spec) {
            if ($spec->isSegment()) {
                continue;
            }

            $events[$spec->name] = $this->event($cast, $editionId, $calendar, $spec, $credentials);

            if ($spec->isPageant) {
                $segments = array_values(array_filter($specs, static fn (DemoEventSpec $candidate): bool => $candidate->pageantName === $spec->name));
                $events = [...$events, ...$this->segments($cast, $editionId, $calendar, $events[$spec->name], $segments, $credentials)];
            }
        }

        return new DemoWorld($editionId, $cast, $calendar, $events);
    }

    /**
     * @param  list<DemoEventSpec>  $specs
     * @return array<string, DemoEventRecord>
     */
    private function segments(DemoCast $cast, int $editionId, DemoCalendar $calendar, DemoEventRecord $pageant, array $specs, DemoCredentials $credentials): array
    {
        $inputs = array_map(static fn (DemoEventSpec $spec): SegmentInputData => new SegmentInputData(null, mb_substr($spec->name, mb_strlen($pageant->spec->name.SegmentRules::NAME_SEPARATOR)), $spec->weightHundredths), $specs);
        $segmentIds = $this->saveSegments->execute($cast->organizer, new SaveSegmentsData($pageant->eventId, $inputs));
        $this->copyVolunteers->execute($cast->tabulator(), new CopyVolunteersData($pageant->eventId, [(int) $pageant->volunteer->id], $segmentIds));

        $records = [];
        $setups = [];

        foreach ($specs as $index => $spec) {
            $eventId = $segmentIds[$index];
            $event = $this->saveEvent->execute($cast->organizer, new SaveEventData(
                $eventId,
                null,
                $this->categoryId($spec->category),
                $spec->name,
                ScoringFormat::Rubric,
                true,
                true,
                TiePolicy::Average,
                ForfeitPolicy::CloseGap,
                RoundRule::None,
                null,
                isOpenToPublic: $spec->isOpenToPublic,
            ));
            $round = $spec->rounds[0];
            $entryIds = $this->entryIds($eventId);
            $saved = $this->saveRound->execute($cast->organizer, new SaveRoundData(
                id: null,
                eventId: $eventId,
                name: $round->name,
                sequence: $round->sequence,
                kind: RoundKind::Judged,
                entryOrder: $this->performanceOrder($entryIds, $round->sequence),
                format: RoundFormat::Ranked,
                venueId: $round->session->venue === null ? null : $this->venueId($round->session->venue),
                startsAt: $calendar->at($round->session->day, $round->session->startsAt),
                endsAt: $round->session->endsAt === null ? null : $calendar->at($round->session->day, $round->session->endsAt),
                dayNumber: (string) $round->session->day,
                sides: [],
            ));
            $this->setUpJudging($cast, $editionId, $event, $spec);
            $setups[$spec->judgeCount][] = $eventId;
            $records[$spec->name] = [$spec, $eventId, $entryIds, [$round->name => $saved->id]];
        }

        ksort($setups);
        $seated = [];

        foreach ($setups as $count => $eventIds) {
            $newSeats = array_slice(self::ORDINALS, count($seated), $count - count($seated), true);

            foreach ($newSeats as $seat => $ordinal) {
                $issued = $this->assignJudge->execute($cast->organizer, new AssignJudgeData(
                    $eventIds[0],
                    ($specs[0]->panel ?? throw new RuntimeException('No demo judge panel for '.$pageant->spec->name.'.')).'-J'.($seat + 1),
                    'Demo Judge '.$pageant->spec->name.' '.$ordinal,
                    'Demo panel',
                ));
                $seated[$seat] = new DemoJudge($issued->judgeId, $issued->handle);
                $credentials->add('Judge, '.$issued->eventName, $issued->handle, $issued->pin);
            }

            $judgeIds = array_map(static fn (DemoJudge $judge): int => $judge->judgeId, array_slice($seated, 0, $count));

            foreach ($this->copyJudges->execute($cast->organizer, new CopyJudgesData($pageant->eventId, $judgeIds, $eventIds)) as $issued) {
                $credentials->add('Judge, '.$issued->eventName, $issued->handle, $issued->pin);
            }
        }

        $volunteer = $pageant->volunteer;
        $result = [];

        foreach ($records as $name => [$spec, $eventId, $entryIds, $roundIds]) {
            $result[$name] = new DemoEventRecord($spec, $eventId, $entryIds, $volunteer, $roundIds, array_slice($seated, 0, $spec->judgeCount));
        }

        return $result;
    }

    private function edition(ActorData $organizer, DemoCalendar $calendar): int
    {
        $edition = $this->saveEdition->execute($organizer, new SaveEditionData(
            null,
            DemoScenario::EDITION_NAME,
            (int) $calendar->day(DemoScenario::TODAY_DAY)->format('Y'),
            $calendar->firstDay,
            $calendar->lastDay(),
            DemoScenario::RELEASE_DELAY_MINUTES,
            EditionKind::Real,
        ));

        $this->saveTieBreakRules->execute($organizer, new SaveTieBreakRulesData($edition->id, [
            new TieBreakRuleData(1, TieRuleType::TotalPoints),
            new TieBreakRuleData(2, TieRuleType::Manual),
        ]));

        return $edition->id;
    }

    private function event(DemoCast $cast, int $editionId, DemoCalendar $calendar, DemoEventSpec $spec, DemoCredentials $credentials): DemoEventRecord
    {
        $event = $this->saveEvent->execute($cast->organizer, new SaveEventData(
            null,
            $editionId,
            $this->categoryId($spec->category),
            $spec->name,
            $spec->isJudged() ? ScoringFormat::Rubric : ScoringFormat::RankPoints,
            $spec->isScored,
            $spec->isJudged(),
            TiePolicy::Average,
            ForfeitPolicy::CloseGap,
            $spec->isJudged() ? RoundRule::LastRoundOnly : RoundRule::None,
            null,
            $spec->bracket->format ?? CompetitionFormat::FinalRankingOnly,
            isPageant: $spec->isPageant,
            match: $spec->match,
            isOnePlacePerCollege: $spec->isOnePlacePerCollege,
        ));

        $entryIds = $this->entryIds($event->id);
        $generated = $spec->bracket instanceof DemoBracketSpec ? $this->generateBracket($cast->organizer, $event->id, $spec->bracket, $entryIds) : [];

        foreach ($spec->sessions as $session) {
            $this->session($cast->organizer, $event->id, $calendar, $session, $entryIds);
        }

        $volunteer = $cast->volunteerFor($spec->index);

        if (! $spec->isScored) {
            return new DemoEventRecord($spec, $event->id, [], $volunteer, [], []);
        }

        $this->savePointsTable->execute($cast->organizer, new SavePointsTableData($event->id, $this->pointsRows($spec)));

        $roundIds = [];
        $idsBySequence = [];
        $assignments = [new VolunteerInputData((int) $volunteer->id, true)];
        $roundVolunteers = [];

        foreach ($spec->rounds as $round) {
            $planned = $spec->isGenerated() ? $this->plannedRound($generated, $round) : null;
            $saved = $this->saveRound->execute($cast->organizer, new SaveRoundData(
                id: $planned?->id,
                eventId: $event->id,
                name: $round->name,
                sequence: $round->sequence,
                kind: $round->isJudged ? RoundKind::Judged : RoundKind::Informational,
                entryOrder: $round->isJudged ? $this->performanceOrder($entryIds, $round->sequence) : [],
                format: $round->isMatch() ? RoundFormat::Match : RoundFormat::Ranked,
                venueId: $round->session->venue === null ? null : $this->venueId($round->session->venue),
                startsAt: $calendar->at($round->session->day, $round->session->startsAt),
                endsAt: $round->session->endsAt === null ? null : $calendar->at($round->session->day, $round->session->endsAt),
                dayNumber: (string) $round->session->day,
                sides: $planned->sides ?? $this->sides($round, $entryIds, $idsBySequence),
            ));
            $roundIds[$round->name] = $saved->id;
            $idsBySequence[$round->sequence] = $saved->id;

            if (! $round->isJudged) {
                $roundVolunteer = $cast->volunteerFor($spec->index + $round->session->day);
                $assignments[] = new VolunteerInputData((int) $roundVolunteer->id, true, $saved->id);
                $roundVolunteers[$saved->id] = $roundVolunteer;
            }
        }

        $this->assignVolunteers->execute($cast->tabulator(), new AssignVolunteersData($event->id, $assignments));

        $judges = $spec->isJudged() ? $this->judging($cast, $editionId, $event, $spec, $credentials) : [];

        return new DemoEventRecord($spec, $event->id, $entryIds, $volunteer, $roundIds, $judges, $roundVolunteers);
    }

    /**
     * @param  array<string, int>  $entryIds
     * @return array<string, RoundData> The rounds the generator made, keyed by name
     */
    private function generateBracket(ActorData $organizer, int $eventId, DemoBracketSpec $bracket, array $entryIds): array
    {
        $seeding = array_map(static fn (string $code): int => $entryIds[$code] ?? throw new RuntimeException('The demo bracket names a team without an entry.'), $bracket->seeding);
        $generated = [];

        foreach ($this->bracketGenerator->execute($organizer, new GenerateBracketData($eventId, $seeding, $bracket->withThirdPlace)) as $round) {
            $generated[$round->name] = $round;
        }

        return $generated;
    }

    /**
     * @param  array<string, RoundData>  $generated
     */
    private function plannedRound(array $generated, DemoRoundSpec $round): RoundData
    {
        $planned = $generated[$round->name] ?? null;

        return $planned instanceof RoundData && $planned->sequence === $round->sequence
            ? $planned
            : throw new RuntimeException('The generator made no match '.$round->name.' at sequence '.$round->sequence.'.');
    }

    /**
     * @param  array<string, int>  $entryIds
     * @param  array<int, int>  $idsBySequence  Round ids keyed by sequence
     * @return list<RoundSideData>
     */
    private function sides(DemoRoundSpec $round, array $entryIds, array $idsBySequence): array
    {
        $sides = [];

        foreach ($round->sides as $index => [$kind, $value]) {
            $sides[] = $kind === 'entry'
                ? new RoundSideData($index + 1, $entryIds[(string) $value] ?? throw new RuntimeException('The demo round '.$round->name.' names a team without an entry.'))
                : new RoundSideData($index + 1, null, $idsBySequence[(int) $value] ?? throw new RuntimeException('The demo round '.$round->name.' takes a team from an unknown round.'), SideOutcome::from($kind));
        }

        return $sides;
    }

    /**
     * @param  array<string, int>  $entryIds  Entry ids of the event keyed by team code
     */
    private function session(ActorData $organizer, int $eventId, DemoCalendar $calendar, DemoSessionSpec $session, array $entryIds): void
    {
        $playing = array_map(static fn (string $code): int => $entryIds[$code] ?? throw new RuntimeException('The demo session '.$session->label.' names a team without an entry.'), $session->teams);
        sort($playing);

        $this->saveSession->execute($organizer, new SaveSessionData(
            null,
            $eventId,
            $session->venue === null ? null : $this->venueId($session->venue),
            $calendar->at($session->day, $session->startsAt),
            $session->endsAt === null ? null : $calendar->at($session->day, $session->endsAt),
            $session->label,
            (string) $session->day,
            $playing === [] ? null : $playing,
        ));
    }

    /**
     * @return list<DemoJudge>
     */
    private function judging(DemoCast $cast, int $editionId, EventData $event, DemoEventSpec $spec, DemoCredentials $credentials): array
    {
        $this->setUpJudging($cast, $editionId, $event, $spec);

        $panel = $spec->panel ?? throw new RuntimeException('No demo judge panel for '.$event->name.'.');
        $judges = [];

        foreach (array_slice(self::ORDINALS, 0, $spec->judgeCount) as $seat => $ordinal) {
            $issued = $this->assignJudge->execute($cast->organizer, new AssignJudgeData(
                $event->id,
                $panel.'-J'.($seat + 1),
                'Demo Judge '.$event->name.' '.$ordinal,
                'Demo panel',
            ));

            $judges[] = new DemoJudge($issued->judgeId, $issued->handle);
            $credentials->add('Judge, '.$event->name, $issued->handle, $issued->pin);
        }

        return $judges;
    }

    private function setUpJudging(DemoCast $cast, int $editionId, EventData $event, DemoEventSpec $spec): void
    {
        $this->createJudgingSetup->execute(ActorData::system(), $editionId, $event->id);

        $criteria = [];

        foreach ($spec->criteria as $criterion) {
            $criteria[] = new CriterionInputData(null, $criterion['name'], $criterion['weightHundredths']);
        }

        $this->saveJudgingSetup->execute($cast->organizer, new SaveJudgingSetupData(
            $event->id,
            $spec->method,
            new ScaleData(self::SCALE_MIN_THOUSANDTHS, self::SCALE_MAX_THOUSANDTHS, self::SCALE_STEP_THOUSANDTHS),
            $criteria,
        ));
    }

    /**
     * @return list<PointsRowData>
     */
    private function pointsRows(DemoEventSpec $spec): array
    {
        $rows = [];

        foreach ($spec->pointsTenths as $index => $tenths) {
            $rows[] = new PointsRowData($index + 1, $tenths);
        }

        return $rows;
    }

    /**
     * @param  array<string, int>  $entryIds
     * @return list<int> The entries in a performance order that rotates from round to round
     */
    private function performanceOrder(array $entryIds, int $sequence): array
    {
        $ids = array_values($entryIds);
        $shift = $sequence % count($ids);

        return [...array_slice($ids, $shift), ...array_slice($ids, 0, $shift)];
    }

    /**
     * @return array<string, int>
     */
    private function entryIds(int $eventId): array
    {
        $codes = Team::query()->pluck('code', 'id');
        $ids = [];

        foreach (EventEntry::query()->where('event_id', $eventId)->get(['id', 'team_id']) as $entry) {
            $code = $codes->get($entry->team_id);
            $ids[is_string($code) ? $code : throw new RuntimeException('An entry has an unknown team.')] = $entry->id;
        }

        return $ids;
    }

    private function categoryId(string $slug): int
    {
        $id = Category::query()->where('slug', $slug)->value('id');

        return is_int($id) ? $id : throw new RuntimeException('Run the reference seeders first: category '.$slug.' is missing.');
    }

    private function venueId(string $name): int
    {
        $id = Venue::query()->where('name', $name)->value('id');

        return is_int($id) ? $id : throw new RuntimeException('Run the reference seeders first: venue '.$name.' is missing.');
    }
}
