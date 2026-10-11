<?php

declare(strict_types=1);

namespace App\Features\Events\Support;

use App\Features\Directory\DTOs\DepartmentData;
use App\Features\Events\DTOs\EntryData;
use App\Features\Events\Models\EventEntry;

final class EntryMapper
{
    public static function toData(EventEntry $entry, DepartmentData $department): EntryData
    {
        return new EntryData(
            id: $entry->id,
            eventId: $entry->event_id,
            departmentId: $department->id,
            departmentCode: $department->code,
            departmentName: $department->name,
            teamName: $department->teamName,
            label: $entry->label,
            colorFill: $department->colorFill,
            colorText: $department->colorText,
            colorOutline: $department->colorOutline,
        );
    }
}
