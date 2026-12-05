<?php

declare(strict_types=1);

namespace App\Features\Judging\Actions;

use App\Features\Accounts\Contracts\CredentialVault;
use App\Features\Accounts\DTOs\CredentialKey;
use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Judging\Models\Criterion;
use App\Features\Judging\Models\Judge;
use App\Features\Judging\Models\JudgeAssignment;
use App\Features\Judging\Models\JudgingSetup;
use App\Features\Judging\Support\PinIssuer;
use App\Shared\Rehearsal\CopyOrder;
use App\Shared\Rehearsal\RehearsalCopier;
use App\Shared\Rehearsal\RehearsalCopyContext;
use App\Shared\Rehearsal\RehearsalRowCopier;

#[CopyOrder(25)]
final readonly class CopyJudgingToRehearsalAction implements RehearsalCopier
{
    public function __construct(
        private RehearsalRowCopier $rows,
        private EventCatalog $events,
        private PinIssuer $pins,
        private CredentialVault $vault,
    ) {}

    public function execute(RehearsalCopyContext $context): void
    {
        $eventIds = $context->sourceIds('events');

        if ($eventIds === []) {
            return;
        }

        $this->rows->copy($context, 'judging_setups', JudgingSetup::query()->whereIn('event_id', $eventIds)->orderBy('id')->toBase()->get(), ['event_id' => 'events']);

        $setupIds = $context->sourceIds('judging_setups');

        if ($setupIds === []) {
            return;
        }

        $this->rows->copyInBulk($context, 'criteria', Criterion::query()->whereIn('judging_setup_id', $setupIds)->orderBy('id')->toBase()->get(), ['judging_setup_id' => 'judging_setups']);
        $this->copyAssignments($context, $setupIds);
    }

    /**
     * @param  list<int>  $setupIds
     */
    private function copyAssignments(RehearsalCopyContext $context, array $setupIds): void
    {
        $assignments = JudgeAssignment::query()->whereIn('judging_setup_id', $setupIds)->whereNull('removed_at')->orderBy('id')->get();
        $setupEvents = JudgingSetup::query()
            ->whereIn('id', array_values($context->map('judging_setups')))
            ->get()
            ->mapWithKeys(static fn (JudgingSetup $setup): array => [$setup->id => $setup->event_id])
            ->all();
        $judges = [];
        $hashes = [];

        foreach ($assignments as $assignment) {
            $setupId = $context->mapped('judging_setups', $assignment->judging_setup_id);

            if ($setupId === null) {
                continue;
            }

            $judges[$assignment->judge_id] ??= $this->fakeJudge($context, count($judges) + 1);
            $judge = $judges[$assignment->judge_id];
            $pin = $this->pins->issue($hashes[$judge->id] ?? []);
            $hashes[$judge->id][] = $pin->hash;

            $copy = JudgeAssignment::query()->create([
                'judging_setup_id' => $setupId,
                'judge_id' => $judge->id,
                'pin_hash' => $pin->hash,
                'pin_issued_at' => $context->now,
            ]);

            $event = $this->events->find($setupEvents[$setupId] ?? 0);
            $eventName = $event instanceof EventData ? $event->name : '';
            $this->vault->put(CredentialKey::pin($copy->id), $context->actor, $judge->handle.' ('.$eventName.')', $pin->plain);
            $context->addJudgeAssignment($copy->id);
        }
    }

    private function fakeJudge(RehearsalCopyContext $context, int $number): Judge
    {
        return Judge::query()->create([
            'name' => 'Rehearsal Judge '.$number,
            'handle' => sprintf('RHS%d-J%02d', $context->targetEditionId, $number),
            'affiliation' => 'Rehearsal panel',
        ]);
    }
}
