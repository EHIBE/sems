<?php

declare(strict_types=1);

namespace App\Features\Verification\Listeners;

use App\Features\Submissions\Events\ResultSubmitted;
use App\Features\Verification\Actions\RecordSupersededAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;

final class ReleaseClaimOnSupersede implements ShouldQueue
{
    public int $tries = 3;

    public function __construct(private readonly RecordSupersededAction $record) {}

    public function handle(ResultSubmitted $event): void
    {
        if ($event->supersededVersionId === null) {
            return;
        }

        $this->record->execute(ActorData::system(), $event->supersededVersionId);
    }
}
