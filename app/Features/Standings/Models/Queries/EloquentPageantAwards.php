<?php

declare(strict_types=1);

namespace App\Features\Standings\Models\Queries;

use App\Features\Standings\Contracts\PageantAwards;
use App\Features\Standings\DTOs\PageantAwardData;
use App\Features\Standings\Models\Award;
use App\Features\Standings\Models\AwardPlace;
use App\Features\Standings\Models\AwardSegment;
use App\Features\Standings\Models\AwardWinner;
use Illuminate\Database\Eloquent\Relations\HasMany;

final readonly class EloquentPageantAwards implements PageantAwards
{
    public function forPageant(int $pageantId): array
    {
        $awards = Award::query()
            ->where('event_id', $pageantId)
            ->whereNull('archived_at')
            ->whereHas('segments')
            ->with([
                'places:id,award_id,place,points_tenths',
                'segments:id,award_id,event_id,weight_hundredths',
                'winners' => static fn (HasMany $query): HasMany => $query->whereNull('removed_at')->select(['id', 'award_id', 'team_id', 'place']),
            ])
            ->orderBy('title')
            ->get(['id', 'title', 'points_tenths']);

        return array_values($awards->map(static fn (Award $award): PageantAwardData => new PageantAwardData(
            $award->id,
            $award->title,
            [$award->points_tenths, ...array_values($award->places->map(static fn (AwardPlace $place): int => $place->points_tenths)->all())],
            $award->segments->mapWithKeys(static fn (AwardSegment $segment): array => [$segment->event_id => $segment->weight_hundredths])->all(),
            $award->winners->mapWithKeys(static fn (AwardWinner $winner): array => [$winner->place => $winner->team_id])->all(),
        ))->all());
    }
}
