<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Api\Controllers;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Events\Actions\Engines\ListUpcomingSessions;
use App\Features\Events\Contracts\PublicSchedule;
use App\Features\Events\DTOs\PublicScheduleData;
use App\Features\Events\DTOs\PublicSessionData;
use App\Features\PublicRanking\Actions\ShowPublishedSnapshotAction;
use App\Features\PublicRanking\DTOs\PublishedSnapshotData;
use App\Features\PublicRanking\Models\Queries\PublicSlidesQuery;
use App\Shared\Settings\Branding;
use App\Shared\Support\Clock;
use Inertia\Inertia;
use Inertia\Response;

final class RankingPageController
{
    public const int UPCOMING_LIMIT = 12;

    public function __invoke(
        ShowPublishedSnapshotAction $action,
        Branding $branding,
        PublicSlidesQuery $slides,
        PublicSchedule $schedule,
        ListUpcomingSessions $upcoming,
        Clock $clock,
        CurrentEdition $editions,
    ): Response {
        $snapshot = $action->execute();
        $isReleased = $snapshot instanceof PublishedSnapshotData;

        return Inertia::render('Ranking', [
            'snapshot' => $isReleased ? $snapshot->payload : null,
            'release_delay_minutes' => $isReleased ? $editions->find($snapshot->editionId)?->releaseDelayMinutes : null,
            'branding' => $branding->publicData(),
            'slides' => $slides->active(),
            'upcoming' => Inertia::optional(fn (): array => $this->upcoming($schedule->forPublicEdition(), $upcoming, $clock)),
        ]);
    }

    /**
     * @return list<array{event: string, label: string|null, starts_at: string, ends_at: string|null, venue: string|null, open_to_public: bool}>
     */
    private function upcoming(?PublicScheduleData $schedule, ListUpcomingSessions $upcoming, Clock $clock): array
    {
        if (! $schedule instanceof PublicScheduleData) {
            return [];
        }

        return array_map(static fn (PublicSessionData $session): array => [
            'event' => $session->eventName,
            'label' => $session->label,
            'starts_at' => $session->startsAt->utc()->toIso8601String(),
            'ends_at' => $session->endsAt?->utc()->toIso8601String(),
            'venue' => $session->venueName,
            'open_to_public' => $session->isOpenToPublic,
        ], $upcoming->execute($schedule, $clock->now(), self::UPCOMING_LIMIT));
    }
}
