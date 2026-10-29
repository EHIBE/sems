<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum ResultPathStep: int
{
    case Sent = 1;
    case Verified = 2;
    case Released = 3;
    case Complete = 4;

    public static function of(VersionState $state, bool $published): ?self
    {
        return match ($state) {
            VersionState::Submitted, VersionState::UnderReview => self::Verified,
            VersionState::Approved, VersionState::Locked => $published ? self::Complete : self::Released,
            VersionState::Draft, VersionState::Rejected, VersionState::Reopened, VersionState::Superseded, VersionState::Discarded => null,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function checkpoints(): array
    {
        return [
            self::Sent->value => 'Sent',
            self::Verified->value => 'Verified',
            self::Released->value => 'Released',
        ];
    }
}
