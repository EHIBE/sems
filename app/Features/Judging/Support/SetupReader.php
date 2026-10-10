<?php

declare(strict_types=1);

namespace App\Features\Judging\Support;

use App\Features\Judging\DTOs\JudgingSetupData;
use App\Features\Judging\Exceptions\NotFoundException;
use App\Features\Judging\Models\JudgingSetup;

final readonly class SetupReader
{
    public function find(int $eventId): ?JudgingSetupData
    {
        return JudgingSetup::query()
            ->where('event_id', $eventId)
            ->with('criteria')
            ->first()
            ?->toData();
    }

    public function require(int $eventId): JudgingSetupData
    {
        return $this->find($eventId) ?? throw NotFoundException::for('judging setup');
    }

    public function lockedModel(int $eventId): JudgingSetup
    {
        return JudgingSetup::query()
            ->where('event_id', $eventId)
            ->with('criteria')
            ->lockForUpdate()
            ->first() ?? throw NotFoundException::for('judging setup');
    }
}
