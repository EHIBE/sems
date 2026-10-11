<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\Contracts\EventCatalog;

final readonly class ContextLoader
{
    public function __construct(
        private CurrentEdition $editions,
        private EventCatalog $events,
    ) {}

    public function forEvent(int $editionId, int $eventId): ?ComposerContext
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData) {
            return null;
        }

        return new ComposerContext($edition, $this->events->find($eventId));
    }

    public function forEdition(int $editionId): ?ComposerContext
    {
        $edition = $this->editions->find($editionId);

        if (! $edition instanceof EditionData) {
            return null;
        }

        return new ComposerContext($edition, null);
    }

    public function system(): ComposerContext
    {
        return new ComposerContext(null, null);
    }
}
