<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\Enums\RoundRule;
use App\Features\Judging\Enums\JudgeMethod;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeScore;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\Role;
use App\Shared\Authorization\TokenAbilities;
use App\Shared\Support\Clock;
use Carbon\CarbonImmutable;
use Database\Factories\CriterionFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\EventSessionFactory;
use Database\Factories\JudgeAssignmentFactory;
use Database\Factories\JudgeFactory;
use Database\Factories\JudgeRoundLockFactory;
use Database\Factories\JudgingSetupFactory;
use Database\Factories\RoundFactory;
use Database\Factories\TeamFactory;
use Database\Factories\UserFactory;

final class JudgingWorld
{
    public const string START = '2026-12-14 06:00:00';

    private const string EDITION_KEY = 'judging.tests.edition_id';

    private const string TEAMS_KEY = 'judging.tests.team_ids';

    private const array CODES = ['BC', 'CEAT', 'CEAS', 'SHS', 'CHS', 'XA', 'XB', 'XC'];

    private const array CRITERION_NAMES = ['Stage presence', 'Technique', 'Audience impact', 'Costume', 'Music'];

    public static function freezeClock(string $at = self::START): FrozenClock
    {
        $clock = new FrozenClock(CarbonImmutable::parse($at, 'UTC'));

        app()->instance(Clock::class, $clock);

        return $clock;
    }

    public static function activeEdition(): int
    {
        $known = app()->bound(self::EDITION_KEY) ? app()->make(self::EDITION_KEY) : null;

        if (is_int($known)) {
            return $known;
        }

        $id = EditionFactory::new()->real()->active()->createOne()->id;

        app()->instance(self::EDITION_KEY, $id);

        return $id;
    }

    /**
     * @param  list<int>  $weightsHundredths
     * @param  list<int>  $entryOrder  Positions in the entry list that the performance order of the first round names
     */
    public static function scene(
        int $judges = 3,
        int $entries = 3,
        int $rounds = 1,
        JudgeMethod $method = JudgeMethod::Average,
        bool $configured = true,
        ?int $editionId = null,
        array $weightsHundredths = [3000, 4000, 3000],
        bool $withSession = true,
        string $handlePrefix = 'HYS',
        ?RoundRule $roundRule = null,
        bool $locked = false,
        ?string $eventName = null,
        array $entryOrder = [],
        bool $outOfWeight = false,
    ): Scene {
        $editionId ??= self::activeEdition();
        $event = EventFactory::new()->forEdition($editionId)->judged();
        $attributes = [...($roundRule instanceof RoundRule ? ['round_rule' => $roundRule] : []), ...($eventName === null ? [] : ['name' => $eventName])];
        $eventId = ($locked ? $event->locked() : $event)->createOne($attributes)->id;

        $entryIds = [];
        $codes = [];

        foreach (array_slice(self::CODES, 0, $entries) as $code) {
            $entryId = EventEntryFactory::new()->forEvent($eventId)->forTeam(self::team($code))->createOne()->id;
            $entryIds[] = $entryId;
            $codes[$entryId] = $code;
        }

        $roundIds = [];

        for ($sequence = 1; $sequence <= $rounds; $sequence++) {
            $round = RoundFactory::new()->forEvent($eventId)->inSequence($sequence)->judged();

            if ($sequence === 1 && $entryOrder !== []) {
                $round = $round->withEntryOrder(...array_map(static fn (int $position): int => $entryIds[$position], $entryOrder));
            }

            $roundIds[] = $round->createOne()->id;
        }

        if ($withSession) {
            EventSessionFactory::new()->forEvent($eventId)->startingAt('2026-12-14 02:00:00', '2026-12-14 10:00:00')->createOne();
        }

        $setupFactory = JudgingSetupFactory::new()->forEvent($eventId)->withMethod($method);
        $setupFactory = $outOfWeight ? $setupFactory->withScale('0.000', '100.000', '0.500')->scoredOutOfWeight() : $setupFactory;

        $setupId = ($configured && ! $outOfWeight ? $setupFactory->zeroToTenInHalves() : $setupFactory)->createOne()->id;

        $criterionIds = [];

        if ($configured) {
            foreach ($weightsHundredths as $index => $weight) {
                $criterionIds[] = CriterionFactory::new()
                    ->forSetup($setupId)
                    ->named(self::CRITERION_NAMES[$index])
                    ->weighted(sprintf('%d.%02d', intdiv($weight, 100), $weight % 100))
                    ->inSequence($index + 1)
                    ->createOne()
                    ->id;
            }
        }

        $seats = [];

        for ($position = 1; $position <= $judges; $position++) {
            $seats[] = self::seat($eventId, $setupId, $position, $handlePrefix);
        }

        return new Scene($editionId, $eventId, $setupId, $entryIds, $codes, $roundIds, $criterionIds, $seats);
    }

    public static function seat(int $eventId, int $setupId, int $position, string $handlePrefix = 'HYS'): Seat
    {
        $handle = sprintf('%s-J%02d', $handlePrefix, $position);
        $pin = sprintf('%06d', 100000 + $position);
        $judge = JudgeFactory::new()->withHandle($handle)->named("Judge {$position}")->createOne();
        $assignment = JudgeAssignmentFactory::new()->forSetup($setupId)->forJudge($judge->id)->withPin($pin)->createOne();

        return new Seat($assignment->id, $judge->id, $eventId, $handle, $pin);
    }

    public static function fillScores(Scene $scene, Seat $seat, int $roundId, int $revision = 1, int $valueThousandths = 8000): void
    {
        $rows = [];
        $stamp = CarbonImmutable::parse(self::START, 'UTC')->format('Y-m-d H:i:s');

        foreach ($scene->scores($valueThousandths) as $score) {
            $rows[] = [
                'judge_assignment_id' => $seat->assignmentId,
                'round_id' => $roundId,
                'event_entry_id' => $score->eventEntryId,
                'criterion_id' => $score->criterionId,
                'revision' => $revision,
                'value' => sprintf('%d.%03d', intdiv($valueThousandths, 1000), $valueThousandths % 1000),
                'created_at' => $stamp,
                'updated_at' => $stamp,
            ];
        }

        JudgeScore::query()->insert($rows);
    }

    public static function lockDirect(Seat $seat, int $roundId, int $revision = 1): void
    {
        JudgeRoundLockFactory::new()->forAssignment($seat->assignmentId)->forRound($roundId)->atRevision($revision)->createOne();
    }

    public static function token(Seat $seat, ?CarbonImmutable $expiresAt = null): string
    {
        $judge = Judge::query()->findOrFail($seat->judgeId);

        return $judge->createToken('test', [TokenAbilities::judgeEvent($seat->eventId)], $expiresAt ?? CarbonImmutable::parse('2027-01-01 00:00:00', 'UTC'))->plainTextToken;
    }

    public static function eventName(Scene $scene): string
    {
        return resolve(EventCatalog::class)->find($scene->eventId)->name ?? '';
    }

    public static function roundName(int $roundId): string
    {
        return resolve(RoundCatalog::class)->find($roundId)->name ?? '';
    }

    /**
     * @return array<int, string> The team name of each entry, keyed by entry id
     */
    public static function teamNames(Scene $scene): array
    {
        $names = [];

        foreach (resolve(EventCatalog::class)->entries($scene->eventId) as $entry) {
            $names[$entry->id] = $entry->teamName;
        }

        return $names;
    }

    public static function tabulator(): ActorData
    {
        return self::user(Role::Tabulator);
    }

    public static function organizer(): ActorData
    {
        return self::user(Role::Organizer);
    }

    public static function user(Role $role): ActorData
    {
        $factory = UserFactory::new();

        $user = match ($role) {
            Role::SuperAdmin => $factory->superAdmin()->createOne(),
            Role::Admin => $factory->admin()->createOne(),
            Role::Organizer => $factory->organizer()->createOne(),
            Role::Tabulator => $factory->tabulator()->createOne(),
            Role::Publication => $factory->publication()->createOne(),
            Role::Volunteer => $factory->volunteer()->createOne(),
        };

        return $user->toActorData();
    }

    private static function team(string $code): int
    {
        $known = app()->bound(self::TEAMS_KEY) ? app()->make(self::TEAMS_KEY) : [];
        $ids = [];

        foreach (is_array($known) ? $known : [] as $knownCode => $knownId) {
            if (is_string($knownCode) && is_int($knownId)) {
                $ids[$knownCode] = $knownId;
            }
        }

        if (isset($ids[$code])) {
            return $ids[$code];
        }

        $ids[$code] = TeamFactory::new()->createOne(['code' => $code, 'squad_name' => $code.' team'])->id;

        app()->instance(self::TEAMS_KEY, $ids);

        return $ids[$code];
    }
}
