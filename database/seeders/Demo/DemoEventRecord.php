<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Submissions\DTOs\ResultEntryData;
use App\Shared\Authorization\ActorData;
use RuntimeException;

final readonly class DemoEventRecord
{
    /**
     * @param  array<string, int>  $entryIds
     * @param  array<string, int>  $roundIds
     * @param  list<DemoJudge>  $judges
     * @param  array<int, ActorData>  $roundVolunteers  The primary volunteer of each round, keyed by round id
     */
    public function __construct(
        public DemoEventSpec $spec,
        public int $eventId,
        public array $entryIds,
        public ActorData $volunteer,
        public array $roundIds,
        public array $judges,
        public array $roundVolunteers = [],
    ) {}

    public function volunteerFor(?int $roundId): ActorData
    {
        return $roundId === null ? $this->volunteer : ($this->roundVolunteers[$roundId] ?? $this->volunteer);
    }

    /**
     * @param  array<string, int>  $ranks
     * @param  array<string, int>  $rawScores
     * @return list<ResultEntryData>
     */
    public function entries(array $ranks, ?string $forfeit = null, array $rawScores = []): array
    {
        $entries = [];

        foreach ($ranks as $code => $rank) {
            $entries[] = new ResultEntryData($this->entryId($code), EntryStatus::Competing, $rank, $rawScores[$code] ?? null);
        }

        if ($forfeit !== null) {
            $entries[] = new ResultEntryData($this->entryId($forfeit), EntryStatus::Forfeit, null, null);
        }

        return $entries;
    }

    public function entryId(string $code): int
    {
        return $this->entryIds[$code] ?? throw new RuntimeException('The demo event '.$this->spec->name.' has no entry for '.$code.'.');
    }

    public function roundId(string $name): int
    {
        return $this->roundIds[$name] ?? throw new RuntimeException('The demo event '.$this->spec->name.' has no round '.$name.'.');
    }
}
