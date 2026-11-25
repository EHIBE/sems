<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Directory\DTOs\TeamData;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\Models\EventEntry;

final class EntryMapper
{
    public static function toData(EventEntry $entry, TeamData $team): EntryData
    {
        return new EntryData(
            id: $entry->id,
            eventId: $entry->event_id,
            teamId: $team->id,
            teamCode: $team->code,
            teamName: $team->name,
            squadName: $team->squadName,
            label: $entry->label,
            colorFill: $team->colorFill,
            colorText: $team->colorText,
            colorOutline: $team->colorOutline,
            logoUrl: $team->logoUrl(),
        );
    }
}
