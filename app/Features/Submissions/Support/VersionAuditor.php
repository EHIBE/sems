<?php

declare(strict_types=1);

namespace App\Features\Submissions\Support;

use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Audit\AuditAction;
use App\Shared\Audit\AuditEntryData;
use App\Shared\Audit\AuditRecorder;
use App\Shared\Audit\AuditSubject;
use App\Shared\Authorization\ActorData;
use Carbon\CarbonImmutable;

final readonly class VersionAuditor
{
    public function __construct(private AuditRecorder $audit) {}

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @param  array<string, mixed>|null  $before
     */
    public function created(
        AuditAction $action,
        ActorData $actor,
        ResultVersion $version,
        ?int $editionId,
        array $entries,
        ?array $before = null,
        ?string $reason = null,
    ): void {
        $this->audit->execute(new AuditEntryData(
            action: $action,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $editionId,
            before: $before,
            after: [...$this->lifecycle($version), 'event_id' => $version->event_id, 'round_id' => $version->round_id, 'corrected' => $version->corrected, 'entries' => $this->entries($entries)],
            reason: $reason,
        ));
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function changed(
        AuditAction $action,
        ActorData $actor,
        ResultVersion $version,
        ?int $editionId,
        array $before,
        array $after,
        ?string $reason = null,
    ): void {
        $this->audit->execute(new AuditEntryData(
            action: $action,
            actor: $actor,
            subject: AuditSubject::ResultVersion,
            subjectId: $version->id,
            editionId: $editionId,
            before: $before,
            after: $after,
            reason: $reason,
        ));
    }

    /**
     * @return array<string, mixed>
     */
    public function lifecycle(ResultVersion $version): array
    {
        return [
            'version_number' => $version->version_number,
            'state' => $version->state->value,
            'submitted_at' => $this->moment($version->submitted_at),
            'approved_at' => $this->moment($version->approved_at),
            'release_at' => $this->moment($version->release_at),
            'published_at' => $this->moment($version->published_at),
            'locked_at' => $this->moment($version->locked_at),
        ];
    }

    /**
     * @param  array<int, ResultEntryData>  $entries
     * @return list<array{event_entry_id: int, status: string, rank: int|null, raw_score: string|null, period_scores: list<int>|null}>
     */
    public function entries(array $entries): array
    {
        $rows = [];

        foreach ($entries as $entry) {
            $rows[] = [
                'event_entry_id' => $entry->eventEntryId,
                'status' => $entry->status->value,
                'rank' => $entry->rank,
                'raw_score' => RawScore::toStored($entry->rawScoreThousandths),
                'period_scores' => $entry->periodScores,
            ];
        }

        return $rows;
    }

    private function moment(?CarbonImmutable $moment): ?string
    {
        return $moment?->utc()->toIso8601String();
    }
}
