<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Requests;

use App\Shared\Media\PhotoStore;
use App\Shared\Media\PhotoTooLargeException;
use Illuminate\Http\UploadedFile;

abstract class UploadsPhoto extends VolunteerRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'file'],
        ];
    }

    public function photoBytes(): string
    {
        $photo = $this->file('photo');

        if (! $photo instanceof UploadedFile) {
            return '';
        }

        $size = $photo->getSize();

        if (is_int($size) && $size > PhotoStore::MAX_BYTES) {
            throw PhotoTooLargeException::exceeding(PhotoStore::MAX_BYTES);
        }

        return $photo->getContent();
    }
}
