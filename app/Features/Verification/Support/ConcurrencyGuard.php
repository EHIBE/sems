<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Exceptions\VersionConflictException;

final readonly class ConcurrencyGuard
{
    public function __construct(private ResultVersions $versions) {}

    /**
     * @param  array<int, VersionState>  $allowed
     */
    public function ensure(ResultVersionData $version, int $expectedVersionNumber, array $allowed): void
    {
        if ($version->versionNumber !== $expectedVersionNumber) {
            $current = $this->versions->latestInScope($version->eventId, $version->roundId) ?? $version;

            throw VersionConflictException::versionChanged($current->versionNumber, $current->state);
        }

        if (! in_array($version->state, $allowed, true)) {
            throw VersionConflictException::stateNotAllowed($version->versionNumber, $version->state);
        }
    }
}
