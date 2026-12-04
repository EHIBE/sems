<?php

declare(strict_types=1);

namespace App\Features\Coverage\Tests\Support;

use Carbon\CarbonImmutable;
use Database\Factories\EditionFactory;
use Database\Factories\EventFactory;
use Database\Factories\RoundFactory;
use Illuminate\Support\Facades\DB;

final class CoverageWorld
{
    public static function edition(): int
    {
        $existing = DB::table('editions')->where('kind', 'real')->where('status', 'active')->value('id');

        return is_numeric($existing) ? (int) $existing : EditionFactory::new()->real()->active()->createOne()->id;
    }

    public static function round(int $editionId, ?CarbonImmutable $startsAt = null): int
    {
        $event = EventFactory::new()->forEdition($editionId)->createOne();
        $factory = RoundFactory::new()->forEvent($event->id);

        return ($startsAt instanceof CarbonImmutable ? $factory->scheduled($startsAt) : $factory)->createOne()->id;
    }
}
