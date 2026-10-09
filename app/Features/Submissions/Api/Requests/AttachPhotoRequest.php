<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\DTOs\AttachPhotoData;

final class AttachPhotoRequest extends UploadsPhoto
{
    public function toData(int $versionId): AttachPhotoData
    {
        return new AttachPhotoData($versionId, $this->photoBytes());
    }
}
