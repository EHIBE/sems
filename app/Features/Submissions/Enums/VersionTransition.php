<?php

declare(strict_types=1);

namespace App\Features\Submissions\Enums;

enum VersionTransition: string
{
    case Open = 'open';
    case Release = 'release';
    case Approve = 'approve';
    case Reject = 'reject';
    case Lock = 'lock';
    case ApproveRevision = 'approve_revision';
    case Discard = 'discard';
    case Supersede = 'supersede';

    /**
     * @return array<int, VersionState>
     */
    public function allowedFrom(): array
    {
        return match ($this) {
            self::Open => [VersionState::Submitted],
            self::Release => [VersionState::UnderReview],
            self::Approve => [VersionState::UnderReview],
            self::Reject => [VersionState::Submitted, VersionState::UnderReview],
            self::Lock => [VersionState::Approved],
            self::ApproveRevision, self::Discard => [VersionState::Reopened],
            self::Supersede => [VersionState::Submitted, VersionState::UnderReview, VersionState::Approved, VersionState::Locked],
        };
    }

    public function target(): VersionState
    {
        return match ($this) {
            self::Open => VersionState::UnderReview,
            self::Release => VersionState::Submitted,
            self::Approve, self::ApproveRevision => VersionState::Approved,
            self::Reject => VersionState::Rejected,
            self::Lock => VersionState::Locked,
            self::Discard => VersionState::Discarded,
            self::Supersede => VersionState::Superseded,
        };
    }
}
