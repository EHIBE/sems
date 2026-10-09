<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Support;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Support\SummaryTag;

final class ResultLabels
{
    public static function stateColor(VersionState $state): string
    {
        return match ($state) {
            VersionState::Submitted => 'info',
            VersionState::UnderReview, VersionState::Reopened => 'warning',
            VersionState::Rejected => 'danger',
            VersionState::Approved, VersionState::Locked => 'success',
            VersionState::Draft, VersionState::Superseded, VersionState::Discarded => 'gray',
        };
    }

    public static function tagColor(SummaryTag $tag): string
    {
        return match ($tag) {
            SummaryTag::Submitted => 'info',
            SummaryTag::UnderReview => 'warning',
            SummaryTag::Verified => 'success',
            SummaryTag::Corrected => 'primary',
            SummaryTag::Rejected => 'danger',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function stateOptions(): array
    {
        $options = [];

        foreach (VersionState::cases() as $state) {
            $options[$state->value] = $state->label();
        }

        return $options;
    }
}
