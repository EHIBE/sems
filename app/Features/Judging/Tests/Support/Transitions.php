<?php

declare(strict_types=1);

namespace App\Features\Judging\Tests\Support;

use App\Features\Submissions\Actions\TransitionResultVersionAction;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\DTOs\TransitionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Enums\VersionTransition;
use Carbon\CarbonImmutable;
use Database\Factories\ResultVersionFactory;
use RuntimeException;

final class Transitions
{
    public static function moveTo(Scene $scene, VersionState $state): void
    {
        $version = resolve(ResultVersions::class)->latestInScope($scene->eventId, null) ?? throw new RuntimeException('There is no result version to move.');

        foreach (self::steps($state) as $transition) {
            $version = self::apply($version, $transition);
        }

        if ($state === VersionState::Reopened) {
            ResultVersionFactory::new()->forEvent($scene->eventId)->numbered($version->versionNumber + 1)->reopened($version->id)->createOne();
        }
    }

    /**
     * @return list<VersionTransition>
     */
    private static function steps(VersionState $state): array
    {
        return match ($state) {
            VersionState::UnderReview => [VersionTransition::Open],
            VersionState::Approved, VersionState::Reopened => [VersionTransition::Open, VersionTransition::Approve],
            VersionState::Locked => [VersionTransition::Open, VersionTransition::Approve, VersionTransition::Lock],
            VersionState::Rejected => [VersionTransition::Reject],
            default => [],
        };
    }

    private static function apply(ResultVersionData $version, VersionTransition $transition): ResultVersionData
    {
        return resolve(TransitionResultVersionAction::class)->execute(
            JudgingWorld::tabulator(),
            new TransitionData($version->id, $version->versionNumber, $transition, CarbonImmutable::parse('2026-12-14 08:00:00', 'UTC'), 'Moved by a test of the judging feature.'),
        );
    }
}
