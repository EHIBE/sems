<?php

declare(strict_types=1);

namespace App\Features\Verification\Exceptions;

use App\Features\Submissions\Enums\VersionState;
use App\Shared\Authorization\Role;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;
use App\Shared\Settings\BrandingLabel;
use Carbon\CarbonImmutable;

final class ClaimHeldException extends ProblemException
{
    public static function byAnotherMember(int $versionNumber, VersionState $state, CarbonImmutable $expiresAt): self
    {
        return new self(
            'Another '.BrandingLabel::role(Role::Tabulator).' is reviewing this result.',
            [
                'current' => ['version_number' => $versionNumber, 'state' => $state->value],
                'claim_expires_at' => $expiresAt->utc()->toIso8601String(),
            ],
        );
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
