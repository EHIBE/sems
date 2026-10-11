<?php

declare(strict_types=1);

namespace App\Features\Submissions\Api\Resources;

use App\Features\Submissions\DTOs\AttachmentData;
use App\Features\Submissions\Support\DisplayTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AttachmentResource extends JsonResource
{
    public static $wrap;

    public function __construct(private readonly AttachmentData $attachment)
    {
        parent::__construct($attachment);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->attachment->id,
            'result_version_id' => $this->attachment->resultVersionId,
            'forfeit_report_id' => $this->attachment->forfeitReportId,
            'kind' => $this->attachment->kind->value,
            'mime' => $this->attachment->mime,
            'size' => $this->attachment->size,
            'created_at' => DisplayTime::iso($this->attachment->createdAt),
        ];
    }
}
