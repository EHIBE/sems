<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Features\Submissions\DTOs\AttachForfeitPhotoData;

final class AttachForfeitPhotoRequest extends UploadsPhoto
{
    public function toData(int $reportId): AttachForfeitPhotoData
    {
        return new AttachForfeitPhotoData($reportId, $this->photoBytes());
    }
}
