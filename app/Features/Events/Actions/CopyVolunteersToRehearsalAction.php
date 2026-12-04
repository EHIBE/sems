<?php

declare(strict_types=1);

namespace App\Features\Events\Actions;

use App\Features\Accounts\Support\RehearsalVolunteers;
use App\Features\Events\Models\VolunteerAssignment;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;

#[CopyOrder(30)]
final readonly class CopyVolunteersToRehearsalAction implements RehearsalCopier
{
    public function __construct(
        private RehearsalRowCopier $rows,
        private RehearsalVolunteers $volunteers,
    ) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $eventIds = $context->sourceIds('events');

        if ($eventIds === []) {
            return;
        }

        $assignments = VolunteerAssignment::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get();
        $sourceUserIds = VolunteerAssignment::query()->whereIn('event_id', $eventIds)->get(['user_id'])->map(static fn (VolunteerAssignment $assignment): int => $assignment->user_id)->unique()->values()->all();

        if ($sourceUserIds === []) {
            return;
        }

        $copyUserIds = $this->volunteers->create($context->actor, $context->targetEditionId, count($sourceUserIds));

        foreach ($sourceUserIds as $position => $sourceUserId) {
            $context->remember('users', $sourceUserId, $copyUserIds[$position]);
        }

        $context->addVolunteers($copyUserIds);

        $this->rows->copyInBulk(
            $context,
            'volunteer_assignments',
            $assignments,
            ['event_id' => 'events', 'round_id' => 'rounds', 'user_id' => 'users'],
            ['primary_slot', 'scope_key'],
        );
    }
}
