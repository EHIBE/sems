<?php

declare(strict_types=1);

namespace App\Features\Health\Api\Controllers;

use App\Features\Health\Actions\CheckServiceHealthAction;
use App\Features\Health\Api\Resources\ServiceHealthResource;

final class ShowHealthController
{
    public function __invoke(CheckServiceHealthAction $check): ServiceHealthResource
    {
        return new ServiceHealthResource($check->execute());
    }
}
