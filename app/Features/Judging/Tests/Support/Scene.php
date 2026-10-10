<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Judging\DTOs\ScoreInputData;

final readonly class Scene
{
    /**
     * @param  list<int>  $entryIds
     * @param  array<int, string>  $codes  Department code keyed by entry id
     * @param  list<int>  $roundIds  Judged rounds in sequence order
     * @param  list<int>  $criterionIds
     * @param  list<Seat>  $seats
     */
    public function __construct(
        public int $editionId,
        public int $eventId,
        public int $setupId,
        public array $entryIds,
        public array $codes,
        public array $roundIds,
        public array $criterionIds,
        public array $seats,
    ) {}

    public function roundId(int $position = 0): int
    {
        return $this->roundIds[$position];
    }

    public function seat(int $position = 0): Seat
    {
        return $this->seats[$position];
    }

    /**
     * @return list<ScoreInputData>
     */
    public function scores(int $valueThousandths): array
    {
        $scores = [];

        foreach ($this->entryIds as $entryId) {
            foreach ($this->criterionIds as $criterionId) {
                $scores[] = new ScoreInputData($entryId, $criterionId, $valueThousandths);
            }
        }

        return $scores;
    }

    /**
     * @param  list<int>  $valuesThousandths  One value per entry in entry order, the same for every criterion
     * @return list<ScoreInputData>
     */
    public function scoresPerEntry(array $valuesThousandths): array
    {
        $scores = [];

        foreach ($this->entryIds as $index => $entryId) {
            foreach ($this->criterionIds as $criterionId) {
                $scores[] = new ScoreInputData($entryId, $criterionId, $valuesThousandths[$index]);
            }
        }

        return $scores;
    }
}
