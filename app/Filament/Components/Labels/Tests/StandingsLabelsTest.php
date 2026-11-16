<?php

declare(strict_types=1);

use App\Features\Scoring\Enums\EntryStatus;
use App\Features\Scoring\Enums\Medal;
use App\Features\Standings\DTOs\EventPointsLineData;
use App\Filament\Components\Labels\StandingsLabels;

it('shows the raw points, the deduction and the adjusted points of an event line', function (int $deducted, string $expected): void {
    $line = new EventPointsLineData(1, 1, 'Basketball', EntryStatus::Competing, 1, 100, Medal::Gold, $deducted);

    expect(StandingsLabels::line($line))->toBe($expected);
})->with([
    'without a deduction' => [0, 'Basketball: rank 1, 10.0 points, gold'],
    'with a deduction' => [30, 'Basketball: rank 1, 10.0 points, less 3.0 = 7.0, gold'],
]);
