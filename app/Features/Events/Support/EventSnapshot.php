<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Events\Models\Event;
use App\Features\Events\Models\EventSession;

final class EventSnapshot
{
    /**
     * @return array<string, mixed>
     */
    public static function event(Event $event): array
    {
        return [
            'category_id' => $event->category_id,
            'name' => $event->name,
            'scoring_format' => $event->scoring_format->value,
            'competition_format' => $event->competition_format->value,
            'is_scored' => $event->is_scored,
            'is_judged' => $event->is_judged,
            'is_pageant' => $event->is_pageant,
            'is_open_to_public' => $event->is_open_to_public,
            'releases_results' => $event->releases_results,
            'tie_policy' => $event->tie_policy->value,
            'forfeit_policy' => $event->forfeit_policy->value,
            'round_rule' => $event->round_rule->value,
            'release_delay_override' => $event->release_delay_override,
            'has_grand_final_reset' => $event->has_grand_final_reset,
            'period_count' => $event->period_count,
            'final_period_count' => $event->final_period_count,
            'period_label' => $event->period_label,
            'extra_period_label' => $event->extra_period_label,
            'period_winner_rule' => $event->period_winner_rule->value,
            'side_labels' => $event->side_labels->value,
            'one_place_per_college' => $event->one_place_per_college,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function session(EventSession $session): array
    {
        return [
            'venue_id' => $session->venue_id,
            'starts_at' => $session->starts_at->utc()->toIso8601String(),
            'ends_at' => $session->ends_at?->utc()->toIso8601String(),
            'label' => $session->label,
            'day_number' => $session->day_number,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    public static function difference(array $before, array $after): array
    {
        $changedBefore = [];
        $changedAfter = [];

        foreach ($after as $key => $value) {
            if (($before[$key] ?? null) === $value) {
                continue;
            }

            $changedBefore[$key] = $before[$key] ?? null;
            $changedAfter[$key] = $value;
        }

        return [$changedBefore, $changedAfter];
    }
}
