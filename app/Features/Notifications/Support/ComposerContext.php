<?php

declare(strict_types=1);

namespace App\Features\Notifications\Support;

use App\Features\Editions\DTOs\EditionData;
use App\Features\Events\DTOs\EventData;

final readonly class ComposerContext
{
    private const string UNKNOWN_EVENT = 'An event';

    public function __construct(
        public ?EditionData $edition,
        public ?EventData $event,
    ) {}

    public function isRehearsal(): bool
    {
        return $this->edition instanceof EditionData && $this->edition->isRehearsal();
    }

    public function eventLabel(): string
    {
        return $this->event instanceof EventData ? $this->event->name : self::UNKNOWN_EVENT;
    }
}
