<?php

declare(strict_types=1);

namespace App\Features\Events\Contracts;

use App\Features\Events\DTOs\PublicScheduleData;

interface PublicSchedule
{
    public function forPublicEdition(): ?PublicScheduleData;
}
