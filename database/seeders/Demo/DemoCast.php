<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Shared\Authorization\ActorData;

final readonly class DemoCast
{
    /**
     * @param  list<ActorData>  $coa
     * @param  list<ActorData>  $volunteers
     */
    public function __construct(
        public ActorData $jpg,
        public ActorData $ssg,
        public array $coa,
        public array $volunteers,
    ) {}

    public function coa(int $index = 0): ActorData
    {
        return $this->coa[$index % count($this->coa)];
    }

    public function volunteerFor(int $eventIndex): ActorData
    {
        return $this->volunteers[$eventIndex % count($this->volunteers)];
    }
}
