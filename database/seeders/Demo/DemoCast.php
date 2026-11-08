<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Shared\Authorization\ActorData;

final readonly class DemoCast
{
    /**
     * @param  list<ActorData>  $tabulator
     * @param  list<ActorData>  $volunteers
     */
    public function __construct(
        public ActorData $adminUser,
        public ActorData $organizer,
        public array $tabulator,
        public array $volunteers,
    ) {}

    public function tabulator(int $index = 0): ActorData
    {
        return $this->tabulator[$index % count($this->tabulator)];
    }

    public function volunteerFor(int $eventIndex): ActorData
    {
        return $this->volunteers[$eventIndex % count($this->volunteers)];
    }
}
