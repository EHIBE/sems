<?php

declare(strict_types=1);

namespace App\Features\Standings\Contracts;

use App\Features\Standings\DTOs\DeliberationData;

interface DeliberationQuery
{
    public function forEdition(int $editionId): DeliberationData;
}
