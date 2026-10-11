<?php

declare(strict_types=1);

namespace App\Features\Health\DTOs;

use App\Features\Health\Enums\ServiceStatus;

final readonly class ServiceHealthData
{
    public function __construct(public ServiceStatus $status) {}
}
