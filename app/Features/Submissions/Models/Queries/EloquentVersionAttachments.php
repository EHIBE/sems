<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\Contracts\VersionAttachments;
use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\Models\Attachment;

final readonly class EloquentVersionAttachments implements VersionAttachments
{
    private const array COLUMNS = ['id', 'result_version_id', 'forfeit_report_id', 'kind', 'mime', 'size', 'created_at'];

    public function forVersions(array $versionIds): array
    {
        $ids = array_values(array_unique($versionIds));

        if ($ids === []) {
            return [];
        }

        /** @var array<int, list<AttachmentData>> $grouped */
        $grouped = array_fill_keys($ids, []);

        $attachments = Attachment::query()
            ->whereIn('result_version_id', $ids)
            ->orderBy('id')
            ->get(self::COLUMNS);

        foreach ($attachments as $attachment) {
            $grouped[(int) $attachment->result_version_id][] = $attachment->toData();
        }

        return $grouped;
    }
}
