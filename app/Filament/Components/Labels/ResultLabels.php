<?php

declare(strict_types=1);

namespace App\Filament\Components\Labels;

use App\Features\Submissions\Enums\VersionState;
use App\Features\Submissions\Support\SummaryTag;

final class ResultLabels
{
    public static function stateColor(VersionState $state): string
    {
        return $state->getColor();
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
     * @param  list<VersionState>  $states
     * @return array<string, string>
     */
    public static function stateOptions(array $states): array
    {
        $options = [];

        foreach ($states as $state) {
            $options[$state->value] = $state->label();
        }

        return $options;
    }
}
