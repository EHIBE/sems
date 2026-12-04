<?php

declare(strict_types=1);

namespace App\Filament\Components\Queries;

use App\Features\Judging\DTOs\RoundProgressRow;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\ProgressBoard;
use App\Features\Scoring\Contracts\MatchResults;
use App\Features\Scoring\Contracts\RoundCatalog;
use App\Features\Scoring\DTOs\MatchResultData;
use App\Features\Scoring\DTOs\RoundData;
use App\Features\Scoring\Enums\RoundFormat;
use App\Features\Scoring\Enums\RoundKind;
use App\Features\Scoring\Enums\SideOutcome;
use App\Features\Scoring\Models\Round;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Filament\Components\Panel\StaffPanel;
use Filament\Facades\Filament;

final readonly class RoundDetails
{
    public function __construct(
        private RoundCatalog $rounds,
        private ResultVersions $versions,
        private MatchResults $matchResults,
        private ProgressBoard $progress,
        private RoundMatchups $matchups,
    ) {}

    public function showsResults(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== StaffPanel::Publication->value;
    }

    public function latestVersion(Round $round): ?ResultVersionData
    {
        if (! $this->showsResults()) {
            return null;
        }

        if (Filament::getCurrentPanel()?->getId() === StaffPanel::Organizer->value) {
            return $round->official_version_id === null ? null : $this->versions->find($round->official_version_id);
        }

        return $this->versions->latestInScope($round->event_id, $round->id);
    }

    /**
     * @return list<string> The place or outcome and the score of each team in the official result
     */
    public function resultLines(Round $round): array
    {
        $result = $this->officialResult($round);

        if (! $result instanceof MatchResultData) {
            return [];
        }

        $lines = [];

        foreach ($this->matchups->sidesOf($round) as $side) {
            $entry = $side['entry'];

            if ($entry === null) {
                continue;
            }

            $rank = $result->ranks[$entry->id] ?? null;
            $outcome = match (true) {
                $result->isDraw() => 'Drew',
                $rank === null => 'No show',
                $rank === 1 => 'Won',
                default => 'Lost',
            };
            $score = $result->scoreOf($entry->id);
            $lines[] = $entry->teamCode.': '.$outcome.($score === null ? '' : ', score '.FixedPoint::toText($score, FixedPoint::THOUSANDTHS));
        }

        return $lines;
    }

    public function judgedProgress(Round $round): ?string
    {
        if (! $this->showsResults() || $round->kind !== RoundKind::Judged) {
            return null;
        }

        $row = array_find($this->progress->rows(), static fn (RoundProgressRow $candidate): bool => $candidate->roundId === $round->id);

        return $row instanceof RoundProgressRow ? $row->progressText().', '.$row->statusText() : null;
    }

    /**
     * @return list<string>
     */
    public function feeds(Round $round): array
    {
        $lines = [];

        foreach ($this->rounds->forEvent($round->event_id) as $other) {
            foreach ($other->sides as $side) {
                if ($side->sourceRoundId === $round->id && $side->sourceOutcome instanceof SideOutcome) {
                    $lines[] = ($side->sourceOutcome === SideOutcome::Winner ? 'Winner' : 'Loser').' goes to '.$other->name;
                }
            }
        }

        return $lines;
    }

    /**
     * @return list<string>
     */
    public function fedBy(Round $round): array
    {
        $rounds = $this->rounds->forEvent($round->event_id);
        $lines = [];

        foreach ($rounds[$round->id]->sides ?? [] as $side) {
            if ($side->sourceRoundId === null || ! $side->sourceOutcome instanceof SideOutcome) {
                continue;
            }

            $source = $rounds[$side->sourceRoundId] ?? null;
            $lines[] = $side->sourceOutcome->placeholder($source instanceof RoundData ? $source->name : 'an earlier round');
        }

        return $lines;
    }

    private function officialResult(Round $round): ?MatchResultData
    {
        if (! $this->showsResults() || $round->official_version_id === null || $round->format !== RoundFormat::Match) {
            return null;
        }

        return $this->matchResults->forVersions([$round->id => $round->official_version_id])[$round->id] ?? null;
    }
}
