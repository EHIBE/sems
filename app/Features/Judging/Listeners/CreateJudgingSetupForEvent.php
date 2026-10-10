<?php

declare(strict_types=1);

namespace App\Features\Judging\Listeners;

use App\Features\Events\Events\JudgedEventSaved;
use App\Features\Judging\Actions\CreateJudgingSetupAction;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;

final readonly class CreateJudgingSetupForEvent implements ShouldQueue
{
    public function __construct(private CreateJudgingSetupAction $createSetup) {}

    public function handle(JudgedEventSaved $event): void
    {
        $this->createSetup->execute(ActorData::system(), $event->editionId, $event->eventId);
    }
}
