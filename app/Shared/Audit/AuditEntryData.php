<?php

declare(strict_types=1);

namespace App\Shared\Audit;

use App\Shared\Authorization\ActorData;

final readonly class AuditEntryData
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function __construct(
        public AuditAction $action,
        public ActorData $actor,
        public ?AuditSubject $subject = null,
        public ?int $subjectId = null,
        public ?int $editionId = null,
        public ?array $before = null,
        public ?array $after = null,
        public ?string $reason = null,
    ) {}
}
