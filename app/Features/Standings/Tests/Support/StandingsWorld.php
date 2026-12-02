<?php

declare(strict_types=1);

namespace App\Features\Standings\Tests\Support;

use App\Features\Editions\Contracts\OverallScoring;
use App\Features\Editions\Contracts\TieBreakRules;
use App\Features\Editions\Enums\TieRuleType;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\DTOs\EventData;
use App\Features\Events\Enums\ForfeitPolicy;
use App\Features\Events\Enums\RoundRule;
use App\Features\Events\Enums\ScoringFormat;
use App\Features\Events\Enums\TiePolicy;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Actions\RecomputeStandingsAction;
use App\Features\Standings\DTOs\StandingTeamInput;
use App\Features\Submissions\Contracts\OfficialResults;
use App\Features\Submissions\DTOs\OfficialResultData;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Enums\ResultView;
use App\Features\Submissions\Enums\VersionState;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;

final readonly class StandingsWorld
{
    public const int BASKETBALL = 101;

    public const int VOLLEYBALL = 102;

    public const int CHESS = 103;

    public const int SECOND_ENTRY = 500;

    public const int FUTSAL = 104;

    public const int SPORTS = 1;

    public const int ACADEMICS = 2;

    private function __construct(
        public int $editionId,
        public FakeEventCatalog $events,
        public FakeOfficialResults $results,
        public FakeTieBreakRules $rules,
        public FakeOverallScoring $scoring,
    ) {}

    public static function build(bool $rehearsal = false): self
    {
        $factory = EditionFactory::new()->active();
        $edition = $rehearsal ? $factory->rehearsal()->createOne() : $factory->real()->createOne();

        $world = new self($edition->id, new FakeEventCatalog, new FakeOfficialResults, new FakeTieBreakRules, new FakeOverallScoring);
        $world->rules->set($edition->id, Scene::rules(TieRuleType::TotalPoints));

        app()->instance(EventCatalog::class, $world->events);
        app()->instance(OfficialResults::class, $world->results);
        app()->instance(TieBreakRules::class, $world->rules);
        app()->instance(OverallScoring::class, $world->scoring);

        return $world;
    }

    public static function standard(bool $rehearsal = false): self
    {
        $world = self::build($rehearsal);

        $world->scoredEvent(self::BASKETBALL, 'Basketball');
        $world->scoredEvent(self::VOLLEYBALL, 'Volleyball');
        $world->scoredEvent(self::CHESS, 'Chess', categoryId: self::ACADEMICS, categoryName: 'Academics');

        return $world;
    }

    public static function forPages(): self
    {
        $world = self::standard();
        $world->approve(self::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);
        $world->approve(self::VOLLEYBALL, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5]);
        $world->submit(self::CHESS, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => EntryStatus::Forfeit]);

        resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

        return $world;
    }

    public static function forDayPoints(): self
    {
        FrozenClock::at('2026-12-14 12:00:00');
        $world = self::forPages();

        foreach ([self::BASKETBALL => '2026-12-14 02:00:00', self::VOLLEYBALL => '2026-12-14 04:00:00', self::CHESS => '2026-12-15 02:00:00'] as $eventId => $endsAt) {
            EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $eventId]);
            $end = CarbonImmutable::parse($endsAt, 'UTC');
            RoundFactory::new()->forEvent($eventId)->scheduled($end->subHour(), $end, $eventId === self::CHESS ? '2' : '1')->createOne();
        }

        return $world;
    }

    public static function forPercentagePages(): self
    {
        $world = self::standard();
        $world->scoring->set($world->editionId, Scene::percentage([self::SPORTS => ['Sports', 6000], self::ACADEMICS => ['Academics', 4000]]));
        $world->approve(self::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);
        $world->approve(self::CHESS, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

        resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

        return $world;
    }

    public static function forDeliberation(): self
    {
        $world = self::standard();

        foreach ([self::BASKETBALL, self::VOLLEYBALL, self::CHESS] as $eventId) {
            EventFactory::new()->forEdition($world->editionId)->createOne(['id' => $eventId]);
            $world->events->lock($eventId, CarbonImmutable::parse('2026-03-27 10:00:00', 'UTC'));
        }

        foreach (array_keys(Scene::teams()) as $teamId) {
            TeamFactory::new()->createOne(['id' => $teamId]);
        }

        $world->approveExamples();

        return $world;
    }

    public static function tied(): self
    {
        $world = self::standard();
        $world->approve(self::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 1, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);

        resolve(RecomputeStandingsAction::class)->execute(ActorData::system(), $world->editionId);

        return $world;
    }

    /**
     * @param  array<int, int>|null  $table  Points in tenths keyed by rank, the 10, 8, 6, 4, 2 table when null
     * @param  array<int, int>|null  $teamIds
     * @param  list<int>  $secondEntryTeamIds  Teams that enter a second, labelled entry, numbered SECOND_ENTRY above the first
     */
    public function scoredEvent(
        int $eventId,
        string $name,
        ?array $table = null,
        int $categoryId = self::SPORTS,
        string $categoryName = 'Sports',
        TiePolicy $tie = TiePolicy::Average,
        ForfeitPolicy $forfeit = ForfeitPolicy::CloseGap,
        bool $scored = true,
        ?array $teamIds = null,
        ?int $editionId = null,
        ?int $parentEventId = null,
        array $secondEntryTeamIds = [],
    ): void {
        $this->events->add(
            new EventData(
                id: $eventId,
                editionId: $editionId ?? $this->editionId,
                categoryId: $categoryId,
                categoryName: $categoryName,
                name: $name,
                scoringFormat: ScoringFormat::RankPoints,
                isScored: $scored,
                isJudged: false,
                tiePolicy: $tie,
                forfeitPolicy: $forfeit,
                roundRule: RoundRule::None,
                releaseDelayOverride: null,
                officialVersionId: null,
                lockedAt: null,
                parentEventId: $parentEventId,
                segmentWeightHundredths: $parentEventId === null ? null : 10000,
            ),
            [
                ...$this->entries($eventId, $teamIds ?? array_keys(Scene::teams())),
                ...array_map(fn (int $teamId): EntryData => $this->entry($eventId, Scene::teams()[$teamId], self::SECOND_ENTRY), $secondEntryTeamIds),
            ],
            $table ?? Scene::points(10, 8, 6, 4, 2),
        );
    }

    public function approveExamples(): void
    {
        $this->approve(self::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);
        $this->approve(self::VOLLEYBALL, [Scene::CEAT => 1, Scene::BC => 2, Scene::CEAS => 2, Scene::SHS => 4, Scene::CHS => 5]);
        $this->approve(self::CHESS, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => EntryStatus::Forfeit]);
    }

    public function approveExampleE(): void
    {
        $this->scoredEvent(self::FUTSAL, 'Futsal');

        $this->approve(self::BASKETBALL, [Scene::BC => 1, Scene::CEAT => 2, Scene::CEAS => 3, Scene::SHS => 4, Scene::CHS => 5]);
        $this->approve(self::VOLLEYBALL, [Scene::BC => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4, Scene::CEAT => 5]);
        $this->approve(self::CHESS, [Scene::CEAS => 1, Scene::BC => 2, Scene::CEAT => 2, Scene::SHS => 4, Scene::CHS => 5]);
        $this->approve(self::FUTSAL, [Scene::BC => EntryStatus::Forfeit, Scene::CEAT => 1, Scene::CEAS => 2, Scene::SHS => 3, Scene::CHS => 4]);
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements  Team id to rank, or to a status that does not compete
     */
    public function approve(int $eventId, array $placements, int $versionNumber = 1, bool $corrected = false): void
    {
        $result = $this->result($eventId, $placements, VersionState::Approved, $versionNumber, $corrected, null, []);

        $this->results->put(ResultView::Official, $result);
        $this->results->put(ResultView::Projected, $result);
    }

    /**
     * @param  list<ResultEntryData>  $entries
     */
    public function approveEntries(int $eventId, array $entries): void
    {
        $result = $this->result($eventId, [], VersionState::Approved, 1, false, null, []);
        $result = new OfficialResultData($result->eventId, $result->versionId, $result->versionNumber, $result->state, $result->corrected, $result->approvedAt, $result->releaseAt, $result->publishedAt, $entries, []);

        $this->results->put(ResultView::Official, $result);
        $this->results->put(ResultView::Projected, $result);
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements
     */
    public function submit(int $eventId, array $placements, int $versionNumber = 1): void
    {
        $this->results->put(
            ResultView::Projected,
            $this->result($eventId, $placements, VersionState::Submitted, $versionNumber, false, null, []),
        );
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements
     * @param  array<int, int|EntryStatus>  $previous  Placements of the version published before this one
     */
    public function release(
        int $eventId,
        array $placements,
        CarbonImmutable $publishedAt,
        int $versionNumber = 1,
        bool $corrected = false,
        array $previous = [],
    ): void {
        $result = $this->result($eventId, $placements, VersionState::Approved, $versionNumber, $corrected, $publishedAt, $previous);

        $this->results->put(ResultView::Official, $result);
        $this->results->put(ResultView::Projected, $result);
        $this->results->put(ResultView::Released, $result);
    }

    /**
     * @param  array<int, int>  $teamIds
     * @return array<int, EntryData>
     */
    private function entries(int $eventId, array $teamIds): array
    {
        $entries = [];

        foreach ($teamIds as $teamId) {
            $team = Scene::teams()[$teamId];

            $entries[] = $this->entry($eventId, $team);
        }

        return $entries;
    }

    private function entry(int $eventId, StandingTeamInput $team, int $offset = 0): EntryData
    {
        return new EntryData(
            id: Scene::entryId($eventId, $team->id) + $offset,
            eventId: $eventId,
            teamId: $team->id,
            teamCode: $team->code,
            teamName: $team->name,
            squadName: $team->squadName,
            label: $offset === 0 ? null : 'B',
            colorFill: $team->colorFill,
            colorText: $team->colorText,
            colorOutline: $team->colorOutline,
        );
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements
     * @param  array<int, int|EntryStatus>  $previous
     */
    private function result(
        int $eventId,
        array $placements,
        VersionState $state,
        int $versionNumber,
        bool $corrected,
        ?CarbonImmutable $publishedAt,
        array $previous,
    ): OfficialResultData {
        return new OfficialResultData(
            eventId: $eventId,
            versionId: $eventId * 10 + $versionNumber,
            versionNumber: $versionNumber,
            state: $state,
            corrected: $corrected,
            approvedAt: $state->isOfficial() ? CarbonImmutable::parse('2026-12-14 04:00:00', 'UTC') : null,
            releaseAt: $publishedAt,
            publishedAt: $publishedAt,
            entries: $this->resultEntries($eventId, $placements),
            previousPublishedEntries: $this->resultEntries($eventId, $previous),
        );
    }

    /**
     * @param  array<int, int|EntryStatus>  $placements
     * @return array<int, ResultEntryData>
     */
    private function resultEntries(int $eventId, array $placements): array
    {
        $entries = [];

        foreach ($placements as $teamId => $placement) {
            $entries[] = $placement instanceof EntryStatus
                ? new ResultEntryData(Scene::entryId($eventId, $teamId), $placement, null, null)
                : new ResultEntryData(Scene::entryId($eventId, $teamId), EntryStatus::Competing, $placement, null);
        }

        return $entries;
    }
}
