<?php

declare(strict_types=1);

namespace App\Features\Verification\Support;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Events\DTOs\EventData;
use App\Features\Submissions\Contracts\ResultVersions;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Verification\Exceptions\NotFoundException;

final readonly class Subjects
{
    public function __construct(
        private ResultVersions $versions,
        private EventCatalog $events,
    ) {}

    public function version(int $versionId): ResultVersionData
    {
        return $this->versions->find($versionId) ?? throw NotFoundException::for('result');
    }

    public function lockedVersion(int $versionId): ResultVersionData
    {
        return $this->versions->findForUpdate($versionId) ?? throw NotFoundException::for('result');
    }

    public function event(int $eventId): EventData
    {
        return $this->events->find($eventId) ?? throw NotFoundException::for('event');
    }
}
