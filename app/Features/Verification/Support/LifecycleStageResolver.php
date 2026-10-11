<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\DTOs\EventData;
use App\Features\Events\DTOs\SessionData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Verification\Enums\LifecycleStage;
use Carbon\CarbonImmutable;

final class LifecycleStageResolver
{
    /**
     * @param  array<int, SessionData>  $sessions
     */
    public static function resolve(
        EventData $event,
        ?ResultVersionData $latest,
        ?ResultVersionData $official,
        array $sessions,
        CarbonImmutable $now,
    ): LifecycleStage {
        $pending = self::pending($latest);

        if ($pending instanceof LifecycleStage) {
            return $pending;
        }

        if ($official instanceof ResultVersionData) {
            return self::official($official, $event);
        }

        if ($event->isLocked()) {
            return LifecycleStage::Locked;
        }

        return self::hasEnded($sessions, $now) ? LifecycleStage::AwaitingResult : LifecycleStage::Scheduled;
    }

    private static function pending(?ResultVersionData $latest): ?LifecycleStage
    {
        if (! $latest instanceof ResultVersionData) {
            return null;
        }

        return match ($latest->state) {
            VersionState::Submitted => LifecycleStage::Submitted,
            VersionState::UnderReview, VersionState::Reopened => LifecycleStage::UnderReview,
            default => null,
        };
    }

    private static function official(ResultVersionData $official, EventData $event): LifecycleStage
    {
        if ($official->state === VersionState::Locked || $event->isLocked()) {
            return LifecycleStage::Locked;
        }

        return $official->publishedAt instanceof CarbonImmutable ? LifecycleStage::Published : LifecycleStage::Approved;
    }

    /**
     * @param  array<int, SessionData>  $sessions
     */
    private static function hasEnded(array $sessions, CarbonImmutable $now): bool
    {
        if ($sessions === []) {
            return false;
        }

        foreach ($sessions as $session) {
            $over = $session->endsAt ?? $session->startsAt;

            if ($over->greaterThan($now)) {
                return false;
            }
        }

        return true;
    }
}
