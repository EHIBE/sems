<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

interface RejectionReasons
{
    /**
     * @param  array<int, int>  $versionIds
     * @return array<int, string> The tabulator reason of each rejected version, keyed by version id. Versions without a reason are absent
     */
    public function forVersions(array $versionIds): array;
}
