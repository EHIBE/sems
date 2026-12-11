<?php

declare(strict_types=1);

namespace Database\Seeders\Schedule;

use RuntimeException;

final class ScheduleRefusedException extends RuntimeException
{
    public static function referenceDataMissing(string $what): self
    {
        return new self('The schedule needs '.$what.' first. Run php artisan db:seed --class=ProductionSeeder. Nothing was changed.');
    }

    public static function noOrganizer(): self
    {
        return new self('The schedule is written as an active organizer and none exists. Create one in the admin panel first. Nothing was changed.');
    }

    public static function conflictingEdition(string $name): self
    {
        return new self('A real edition named "'.$name.'" is still open, so the schedule was not seeded. Close it or seed an empty database. Nothing was changed.');
    }

    public static function unplannedMatch(string $event, int $planned, int $expected): self
    {
        return new self('The bracket of '.$event.' plans '.$planned.' matches and the schedule lists '.$expected.'. Nothing was changed.');
    }
}
