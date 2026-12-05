<?php

declare(strict_types=1);

namespace App\Features\Scoring\Actions;

use App\Features\Scoring\Models\Round;
use App\Features\Scoring\Models\RoundSide;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;

#[CopyOrder(20)]
final readonly class CopyRoundsToRehearsalAction implements RehearsalCopier
{
    public function __construct(private RehearsalRowCopier $rows) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $eventIds = $context->sourceIds('events');

        if ($eventIds === []) {
            return;
        }

        $this->rows->copy(
            $context,
            'rounds',
            Round::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get(),
            ['event_id' => 'events'],
            set: ['official_version_id' => null],
        );

        $roundIds = $context->sourceIds('rounds');

        if ($roundIds === []) {
            return;
        }

        $this->rows->copyInBulk(
            $context,
            'round_sides',
            RoundSide::query()->whereIn('round_id', $roundIds)->orderBy('id')->toBase()->get(),
            ['round_id' => 'rounds', 'event_entry_id' => 'event_entries', 'source_round_id' => 'rounds'],
        );
    }
}
