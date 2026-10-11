<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Verification\Enums\VerificationDecision;

final class Labels
{
    public static function entryStatus(EntryStatus $status): string
    {
        return match ($status) {
            EntryStatus::Competing => 'Competing',
            EntryStatus::Forfeit => 'Forfeit',
            EntryStatus::Disqualified => 'Disqualified',
            EntryStatus::NoShow => 'No show',
        };
    }

    public static function decision(VerificationDecision $decision): string
    {
        return $decision->getLabel();
    }

    public static function decisionColor(VerificationDecision $decision): string
    {
        return $decision->colorName();
    }
}
