<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\RejectionReasons;

final readonly class NoRejectionReasons implements RejectionReasons
{
    public function forVersions(array $versionIds): array
    {
        return [];
    }
}
