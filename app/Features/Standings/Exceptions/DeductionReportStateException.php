<?php

declare(strict_types=1);

namespace App\Features\Standings\Exceptions;

use App\Features\Standings\Enums\DeductionReportStatus;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Core\Problems\ProblemType;

final class DeductionReportStateException extends ProblemException
{
    public static function notPending(DeductionReportStatus $status): self
    {
        return new self('This report is already '.mb_strtolower($status->getLabel()).', so it can no longer change.', ['rule' => 'not_pending', 'status' => $status->value]);
    }

    public static function notApproved(DeductionReportStatus $status): self
    {
        return new self('Only an approved report can return to pending. This one is '.mb_strtolower($status->getLabel()).'.', ['rule' => 'not_approved', 'status' => $status->value]);
    }

    public static function crownApproved(string $segmentName, string $pageantName): self
    {
        return new self("The final ranking of {$pageantName} is approved, so a deduction on {$segmentName} cannot change. Reopen the final ranking first.", ['rule' => 'crown_approved']);
    }

    public static function closed(int $editionId): self
    {
        return new self('Deduction reports change only while the edition is active and before the final deliberation is finalized.', ['rule' => 'closed', 'edition_id' => $editionId]);
    }

    public function problemType(): ProblemType
    {
        return ProblemType::VersionConflict;
    }
}
