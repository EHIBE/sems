<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\DTOs\EventData;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\Support\RoundScope;
use App\Features\Scoring\Support\SkippedRounds;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\DTOs\LockPlanData;

final readonly class LockReadiness
{
    private const string FINAL_RANKING = 'The final ranking';

    public function __construct(
        private ResultVersions $versions,
        private RoundCatalog $rounds,
        private RoundScope $scopes,
        private SkippedRounds $skipped,
    ) {}

    public function plan(EventData $event): LockPlanData
    {
        $latest = $this->versions->latestPerScope($event->id);
        $final = $this->check(self::FINAL_RANKING, $event->officialVersionId, $latest[0] ?? null);
        $outcomes = [$final];

        $rounds = $this->rounds->forEvent($event->id);
        $notNeeded = $this->skipped->notNeeded($rounds);

        foreach ($rounds as $round) {
            if ($this->scopes->feedsFinalRanking($event, $round) || in_array($round->id, $notNeeded, true)) {
                continue;
            }

            $outcomes[] = $this->check(str_starts_with($round->name, 'Round ') ? $round->name : 'Round '.$round->name, $round->officialVersionId, $latest[$round->id] ?? null);
        }

        $official = [];
        $blocking = [];

        foreach ($outcomes as $outcome) {
            if ($outcome instanceof ResultVersionData) {
                $official[] = $outcome;

                continue;
            }

            $blocking[] = $outcome;
        }

        return new LockPlanData($official, $blocking, $final instanceof ResultVersionData ? $final : null);
    }

    private function check(string $label, ?int $pointerId, ?ResultVersionData $newest): ResultVersionData|string
    {
        $current = $pointerId === null ? null : $this->versions->find($pointerId);

        if (! $current instanceof ResultVersionData || ! $current->state->isOfficial()) {
            return "{$label} has no approved result";
        }

        if ($newest instanceof ResultVersionData && $newest->id !== $current->id && $newest->state !== VersionState::Discarded) {
            return "{$label} has a newer result that is {$newest->state->label()}";
        }

        return $current;
    }
}
