<?php

declare(strict_types=1);

namespace App\Features\Submissions\DTOs;

use App\Features\Submissions\Enums\AttachmentKind;
use Carbon\CarbonImmutable;

final readonly class AttachmentData
{
    public function __construct(
        public int $id,
        public ?int $resultVersionId,
        public ?int $forfeitReportId,
        public AttachmentKind $kind,
        public string $mime,
        public int $size,
        public CarbonImmutable $createdAt,
    ) {}
}
