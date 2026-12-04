<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Pages;

use App\Features\Verification\Enums\VerificationDecision;
use App\Filament\Components\Pages\VerificationActivityPageBase;
use App\Shared\Settings\BrandingLabel;

final class VerificationActivityPage extends VerificationActivityPageBase
{
    public function getSubheading(): string
    {
        return 'Every approval, correction and lock '.BrandingLabel::tabulator().' recorded in this edition, newest first. Read-only.';
    }

    /**
     * @return list<VerificationDecision>
     */
    protected function decisionKinds(): array
    {
        return [
            VerificationDecision::Approved,
            VerificationDecision::CorrectedApproved,
            VerificationDecision::Locked,
            VerificationDecision::ReopenApproved,
        ];
    }
}
