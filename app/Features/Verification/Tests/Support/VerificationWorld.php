<?php

declare(strict_types=1);

namespace App\Features\Verification\Tests\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Actions\SetOfficialVersionAction;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Actions\SetOfficialRoundVersionAction;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Standings\Contracts\StandingsQuery;
use App\Features\Standings\Enums\StandingView;
use App\Features\Submissions\Actions\MarkVersionsPublishedAction;
use App\Features\Submissions\Contracts\PendingForfeitReports;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Actions\OpenResultAction;
use App\Features\Verification\DTOs\OpenResultData;
use App\Shared\Authorization\ActorData;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\AttachmentFactory;
use Database\Factories\DepartmentFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\RoundFactory;
use Database\Factories\UserFactory;

final class VerificationWorld
{
    private const array CODES = ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS', 'XA', 'XB', 'XC', 'XD', 'XE', 'XF', 'XG', 'XH', 'XI'];

    private const array POINTS = ['10.0', '8.0', '6.0', '4.0', '2.0', '1.0', '1.0', '1.0', '1.0', '1.0', '1.0', '1.0', '1.0', '1.0'];

    private const string DEPARTMENTS_KEY = 'verification.test.departments';

    public static function activeEdition(int $delayMinutes = 120): int
    {
        $existing = resolve(CurrentEdition::class)->activeReal();

        return $existing instanceof EditionData ? $existing->id : EditionFactory::new()->real()->active()->withReleaseDelay($delayMinutes)->createOne()->id;
    }

    public static function freezeClock(string $at = '2026-12-14 06:00:00'): FrozenClock
    {
        $clock = new FrozenClock(CarbonImmutable::parse($at, 'UTC'));

        app()->instance(Clock::class, $clock);

        return $clock;
    }

    /**
     * @param  array{0: string, 1: string|null}|null  $session  Start and end of the only session, none when null
     */
    public static function event(
        ?int $editionId = null,
        int $entries = 3,
        ?int $releaseDelayOverride = null,
        ?string $name = null,
        ?int $categoryId = null,
        bool $locked = false,
        ?array $session = ['2026-12-14 02:00:00', '2026-12-14 04:00:00'],
    ): EventFixture {
        $editionId ??= self::activeEdition();

        $factory = EventFactory::new()->forEdition($editionId);
        $factory = $releaseDelayOverride === null ? $factory : $factory->withReleaseDelay($releaseDelayOverride);
        $factory = $categoryId === null ? $factory : $factory->inCategory($categoryId);
        $factory = $locked ? $factory->locked() : $factory;

        $eventId = ($name === null ? $factory->createOne() : $factory->createOne(['name' => $name]))->id;

        $entryIds = [];
        $codes = [];

        foreach (array_slice(self::CODES, 0, $entries) as $position => $code) {
            $entryId = EventEntryFactory::new()->forEvent($eventId)->forDepartment(self::department($code))->createOne()->id;
            $entryIds[] = $entryId;
            $codes[$entryId] = $code;

            PointsTableRowFactory::new()->forEvent($eventId)->ranked($position + 1, self::POINTS[$position])->createOne();
        }

        if ($session !== null) {
            EventSessionFactory::new()->forEvent($eventId)->startingAt($session[0], $session[1])->createOne();
        }

        return new EventFixture($eventId, $editionId, $entryIds, $codes);
    }

    public static function round(int $eventId, int $sequence = 1, ?string $name = null): int
    {
        $factory = RoundFactory::new()->forEvent($eventId)->inSequence($sequence)->informational();

        return ($name === null ? $factory->createOne() : $factory->createOne(['name' => $name]))->id;
    }

    public static function volunteerId(): int
    {
        return UserFactory::new()->volunteer()->createOne()->id;
    }

    /**
     * @param  list<int>|null  $order  Entry ids in rank order, every entry of the event in the order of its creation when null
     * @param  list<array{event_entry_id: int, status?: EntryStatus, rank?: int|null, raw_score?: string|null}>|null  $entries  Exact entries, instead of $order
     */
    public static function version(
        EventFixture $event,
        VersionState $state = VersionState::Submitted,
        int $number = 1,
        ?int $roundId = null,
        int $photosExpected = 0,
        ?int $createdBy = null,
        ?array $order = null,
        ?int $reopenedFrom = null,
        ?CarbonImmutable $submittedAt = null,
        ?array $entries = null,
        ?string $remarks = null,
        bool $bySystem = false,
        ?CarbonImmutable $publishedAt = null,
    ): int {
        $factory = ResultVersionFactory::new()
            ->forEvent($event->eventId)
            ->numbered($number)
            ->withPhotosExpected($photosExpected)
            ->byUser($createdBy ?? self::volunteerId());

        $factory = $entries === null ? $factory->withRankedEntries(...($order ?? $event->entryIds)) : $factory->withEntries($entries);
        $factory = $roundId === null ? $factory : $factory->forRound($roundId);
        $factory = $submittedAt instanceof CarbonImmutable ? $factory->submittedAt($submittedAt) : $factory;
        $factory = $remarks === null ? $factory : $factory->withRemarks($remarks);
        $factory = $bySystem ? $factory->bySystem() : $factory;
        $factory = $publishedAt instanceof CarbonImmutable ? $factory->published($publishedAt) : $factory;

        $factory = match ($state) {
            VersionState::Draft => $factory->draft(),
            VersionState::Submitted => $factory->submitted(),
            VersionState::UnderReview => $factory->underReview(),
            VersionState::Rejected => $factory->rejected(),
            VersionState::Approved => $factory->approved(),
            VersionState::Locked => $factory->locked(),
            VersionState::Reopened => $factory->reopened($reopenedFrom),
            VersionState::Superseded => $factory->superseded(),
            VersionState::Discarded => $factory->discarded(),
        };

        return $factory->createOne()->id;
    }

    public static function open(ActorData $tabulator, int $versionId, int $expected = 1): ResultVersionData
    {
        return resolve(OpenResultAction::class)->execute($tabulator, new OpenResultData($versionId, $expected));
    }

    /**
     * @return list<ResultEntryData> Every entry competing, ranked 1, 2, 3 in the order given
     */
    public static function ranking(int ...$entryIds): array
    {
        $entries = [];

        foreach (array_values($entryIds) as $position => $entryId) {
            $entries[] = new ResultEntryData($entryId, EntryStatus::Competing, $position + 1, null);
        }

        return $entries;
    }

    public static function stateOf(int $versionId): ?string
    {
        return resolve(ResultVersions::class)->find($versionId)?->state->value;
    }

    public static function versionData(int $versionId): ResultVersionData
    {
        $version = resolve(ResultVersions::class)->find($versionId);

        assert($version instanceof ResultVersionData);

        return $version;
    }

    public static function newestVersionId(int $eventId, ?int $roundId = null): int
    {
        $version = resolve(ResultVersions::class)->latestInScope($eventId, $roundId);

        assert($version instanceof ResultVersionData);

        return $version->id;
    }

    public static function versionCount(): int
    {
        $eventIds = [];

        foreach (resolve(CurrentEdition::class)->all() as $edition) {
            $eventIds = [...$eventIds, ...resolve(EventCatalog::class)->allIdsForEdition($edition->id)];
        }

        return count(resolve(ResultVersions::class)->idsForEvents($eventIds));
    }

    /**
     * @return list<ResultEntryData>
     */
    public static function entriesOf(int $versionId): array
    {
        return array_values(self::versionData($versionId)->entries);
    }

    public static function officialVersion(int $eventId): ?int
    {
        return resolve(EventCatalog::class)->find($eventId)?->officialVersionId;
    }

    public static function roundOfficialVersion(int $roundId): ?int
    {
        $round = resolve(RoundCatalog::class)->find($roundId);

        return $round instanceof RoundData ? $round->officialVersionId : null;
    }

    public static function lockedAt(int $eventId): ?CarbonImmutable
    {
        $event = resolve(EventCatalog::class)->find($eventId);

        return $event instanceof EventData ? $event->lockedAt : null;
    }

    public static function standingsComputed(int $editionId): bool
    {
        $standings = resolve(StandingsQuery::class);

        return $standings->latest($editionId, StandingView::Official) !== null || $standings->latest($editionId, StandingView::Projected) !== null;
    }

    /**
     * @return list<int> Ids of the forfeit reports of the event that still wait for COA
     */
    public static function pendingForfeitIds(int $eventId): array
    {
        return array_map(
            static fn ($report): int => $report->id,
            resolve(PendingForfeitReports::class)->forEvents([$eventId])[$eventId] ?? [],
        );
    }

    public static function point(int $eventId, ?int $versionId): void
    {
        resolve(SetOfficialVersionAction::class)->execute(ActorData::system(), $eventId, $versionId);

        AuditRows::ignoreEverythingSoFar();
    }

    public static function pointRound(int $roundId, ?int $versionId): void
    {
        resolve(SetOfficialRoundVersionAction::class)->execute(ActorData::system(), $roundId, $versionId);

        AuditRows::ignoreEverythingSoFar();
    }

    public static function publish(int $versionId, CarbonImmutable $at): void
    {
        resolve(MarkVersionsPublishedAction::class)->execute(ActorData::system(), [$versionId], $at);

        AuditRows::ignoreEverythingSoFar();
    }

    /**
     * @return list<int> Ids of the new attachments
     */
    public static function attach(int $versionId, int $count = 1): array
    {
        $ids = [];

        for ($index = 0; $index < $count; $index++) {
            $ids[] = AttachmentFactory::new()->forVersion($versionId)->createOne()->id;
        }

        return $ids;
    }

    private static function department(string $code): int
    {
        $known = app()->bound(self::DEPARTMENTS_KEY) ? app(self::DEPARTMENTS_KEY) : [];
        $known = is_array($known) ? $known : [];

        if (is_int($known[$code] ?? null)) {
            return $known[$code];
        }

        $id = DepartmentFactory::new()->createOne(['code' => $code, 'team_name' => $code.' team'])->id;
        $known[$code] = $id;

        app()->instance(self::DEPARTMENTS_KEY, $known);

        return $id;
    }
}
