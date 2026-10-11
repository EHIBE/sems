<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Models\Attachment;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\StoredPhoto;
use Closure;
use Throwable;

final readonly class PhotoUploader
{
    public const int MAX_PER_PARENT = 3;

    public function __construct(private PhotoStore $photos) {}

    /**
     * @template TResult
     *
     * @param  Closure(StoredPhoto): TResult  $persist
     * @return TResult
     */
    public function upload(string $bytes, string $directory, Closure $persist): mixed
    {
        $stored = $this->photos->store($bytes, $directory);

        try {
            return $persist($stored);
        } catch (Throwable $throwable) {
            $this->photos->delete($stored->disk, $stored->path);

            throw $throwable;
        }
    }

    public function record(StoredPhoto $stored, AttachmentKind $kind, ?int $versionId, ?int $forfeitReportId): Attachment
    {
        $attachment = new Attachment;
        $attachment->fill([
            'result_version_id' => $versionId,
            'forfeit_report_id' => $forfeitReportId,
            'kind' => $kind,
            'disk' => $stored->disk,
            'path' => $stored->path,
            'mime' => $stored->mime,
            'size' => $stored->size,
            'sha256' => $stored->sha256,
        ]);
        $attachment->save();

        return $attachment;
    }
}
