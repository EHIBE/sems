<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum RevisionKind: string
{
    case Corrected = 'corrected';
    case Reopened = 'reopened';

    public function target(): VersionState
    {
        return match ($this) {
            self::Corrected => VersionState::Approved,
            self::Reopened => VersionState::Reopened,
        };
    }
}
