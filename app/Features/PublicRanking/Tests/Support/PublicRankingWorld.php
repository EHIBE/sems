<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Tests\Support;

use App\Features\Directory\Actions\SaveCategoryAction;
use App\Features\Directory\Actions\SaveDepartmentAction;
use App\Features\Directory\DTOs\SaveCategoryData;
use App\Features\Directory\DTOs\SaveDepartmentData;
use Carbon\CarbonImmutable;
use Database\Factories\CategoryFactory;
use Database\Factories\DepartmentFactory;
use Database\Factories\EditionCategoryWeightFactory;
use Database\Factories\EditionFactory;
use Database\Factories\EventEntryFactory;
use Database\Factories\EventFactory;
use Database\Factories\PointsTableRowFactory;
use Database\Factories\ResultVersionFactory;
use Database\Factories\TieBreakRuleFactory;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;

final readonly class PublicRankingWorld
{
    private const array DEPARTMENTS = [
        'BC' => ['Business College', 'Red Lions', '#C8102E', '#FFFFFF', null],
        'CEAT' => ['College of Engineering, Architecture, and Technology', 'Orange Foxes', '#F26B0F', '#000000', null],
        'CEAS' => ['College of Education, Arts, and Sciences', 'Black Manta Rays', '#111111', '#FFFFFF', null],
        'SHS' => ['Senior High School', 'Yellow Tamaraws', '#FFD400', '#000000', '#8A6D00'],
        'CHS' => ['College of Health Sciences', 'White Wolves', '#FFFFFF', '#000000', '#6B7280'],
    ];

    private const array POINTS = ['10.0', '8.0', '6.0', '4.0', '2.0'];

    /**
     * @param  array<string, int>  $departments  Department id by code
     */
    private function __construct(
        public int $editionId,
        private array $departments,
        private int $categoryId,
        private int $volunteerId,
    ) {}

    public static function activeReal(int $delayMinutes = 120): self
    {
        return self::in(EditionFactory::new()->real()->active()->withReleaseDelay($delayMinutes)->createOne()->id);
    }

    public static function closedReal(): self
    {
        return self::in(EditionFactory::new()->real()->closed()->createOne()->id);
    }

    public static function activeRehearsal(): self
    {
        return self::in(EditionFactory::new()->rehearsal()->active()->createOne()->id);
    }

    public static function draftReal(): self
    {
        return self::in(EditionFactory::new()->real()->draft()->createOne()->id);
    }

    public function alongside(int $editionId): self
    {
        return new self($editionId, $this->departments, $this->categoryId, $this->volunteerId);
    }

    public function departmentId(string $code): int
    {
        return $this->departments[$code];
    }

    public function categoryId(): int
    {
        return $this->categoryId;
    }

    public function saveDepartment(string $code, string $newCode, string $fill, string $text, ?string $outline): void
    {
        [$name, $team] = self::DEPARTMENTS[$code];

        resolve(SaveDepartmentAction::class)->execute(UserFactory::new()->ssgOfficer()->createOne()->toActorData(), new SaveDepartmentData(
            id: $this->departments[$code],
            code: $newCode,
            name: $name,
            teamName: $team,
            colorFill: $fill,
            colorText: $text,
            colorOutline: $outline,
        ));
    }

    public function renameCategory(string $name): void
    {
        resolve(SaveCategoryAction::class)->execute(UserFactory::new()->ssgOfficer()->createOne()->toActorData(), new SaveCategoryData(
            id: $this->categoryId,
            slug: 'renamed-category',
            name: $name,
            colorToken: 'green',
            sort: 0,
        ));
    }

    public function scoreByPercentage(): void
    {
        DB::table('editions')->where('id', $this->editionId)->update(['overall_scoring_method' => 'percentage']);
        EditionCategoryWeightFactory::new()->createOne(['edition_id' => $this->editionId, 'category_id' => $this->categoryId, 'weight' => '100.00']);
    }

    public function rankByTotalPointsOnly(): void
    {
        TieBreakRuleFactory::new()->createOne(['edition_id' => $this->editionId, 'position' => 1]);
    }

    /**
     * @return array<string, int> Entry id by department code
     */
    public function event(string $name, bool $scored = true): array
    {
        $factory = EventFactory::new()->forEdition($this->editionId)->inCategory($this->categoryId);
        $factory = $scored ? $factory : $factory->unscored();

        $eventId = $factory->createOne(['name' => $name])->id;

        $entries = ['event' => $eventId];
        $position = 0;

        foreach (array_keys(self::DEPARTMENTS) as $code) {
            $entries[$code] = EventEntryFactory::new()->forEvent($eventId)->forDepartment($this->departments[$code])->createOne()->id;
            PointsTableRowFactory::new()->forEvent($eventId)->ranked($position + 1, self::POINTS[$position])->createOne();
            $position++;
        }

        return $entries;
    }

    /**
     * @param  array<string, int>  $event  The array event() returned
     * @param  list<string>  $order  Department codes, first place first
     * @return int Id of the new version, approved and due at $releaseAt
     */
    public function approve(array $event, array $order, CarbonImmutable $releaseAt, int $number = 1, bool $corrected = false, ?CarbonImmutable $publishedAt = null): int
    {
        $entryIds = array_map(static fn (string $code): int => $event[$code], $order);

        $factory = ResultVersionFactory::new()
            ->forEvent($event['event'])
            ->numbered($number)
            ->byUser($this->volunteerId)
            ->approved($releaseAt->subMinutes(120), $releaseAt)
            ->withRankedEntries(...$entryIds);

        $factory = $corrected ? $factory->corrected() : $factory;
        $factory = $publishedAt instanceof CarbonImmutable ? $factory->published($publishedAt) : $factory;

        return $factory->createOne()->id;
    }

    /**
     * @param  array<string, int>  $event  The array event() returned
     * @param  list<string>  $order  Department codes, first place first
     * @return int Id of the new version, submitted and waiting for COA
     */
    public function submit(array $event, array $order): int
    {
        $entryIds = array_map(static fn (string $code): int => $event[$code], $order);

        return ResultVersionFactory::new()
            ->forEvent($event['event'])
            ->byUser($this->volunteerId)
            ->submitted()
            ->withRankedEntries(...$entryIds)
            ->createOne()
            ->id;
    }

    private static function in(int $editionId): self
    {
        $departments = [];

        foreach (self::DEPARTMENTS as $code => [$name, $team, $fill, $text, $outline]) {
            $departments[$code] = DepartmentFactory::new()->createOne([
                'code' => $code,
                'name' => $name,
                'team_name' => $team,
                'color_fill' => $fill,
                'color_text' => $text,
                'color_outline' => $outline,
            ])->id;
        }

        return new self(
            $editionId,
            $departments,
            CategoryFactory::new()->createOne(['name' => 'Sports'])->id,
            UserFactory::new()->volunteer()->createOne()->id,
        );
    }
}
