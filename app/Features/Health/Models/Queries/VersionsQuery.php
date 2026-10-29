<?php

declare(strict_types=1);

namespace App\Features\Health\Models\Queries;

use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\DTOs\RuntimeVersionsData;
use App\Features\Health\Enums\HealthStatus;

final readonly class VersionsQuery
{
    public const string NAME = 'Versions';

    public function __construct(private RuntimeVersionsData $versions) {}

    public function card(): HealthCardData
    {
        return new HealthCardData(
            self::NAME,
            "PHP {$this->versions->php}",
            HealthStatus::Ok,
            "Laravel {$this->versions->laravel}. Application {$this->versions->app}.",
            "Laravel {$this->versions->laravel}, application {$this->versions->app}.",
        );
    }
}
