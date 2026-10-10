<?php

declare(strict_types=1);

namespace App\Features\Submissions\Contracts;

use App\Features\Submissions\DTOs\AttachmentData;

interface VersionAttachments
{
    /**
     * @param  array<int, int>  $versionIds
     * @return array<int, list<AttachmentData>> Every requested version id is a key, an empty list when the version has no photo. Oldest upload first. The stored path and disk are never part of the data
     */
    public function forVersions(array $versionIds): array;
}
