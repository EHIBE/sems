<?php

declare(strict_types=1);

namespace App\Features\Submissions\Models\Queries;

use App\Features\Submissions\DTOs\ResultEntryData;
use App\Features\Submissions\DTOs\ResultVersionData;
use App\Features\Submissions\Enums\AttachmentKind;
use App\Features\Submissions\Exceptions\NotFoundException;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ResultVersion;
use App\Features\Submissions\Support\RawScore;
use Illuminate\Database\Eloquent\Builder;

final readonly class ResultVersionReader
{
    private const string PHOTO_COUNT = 'attachments as photos_received';

    public function find(int $versionId): ?ResultVersionData
    {
        $version = $this->query()->whereKey($versionId)->first();

        return $version instanceof ResultVersion ? $this->map($version) : null;
    }

    public function findForUpdate(int $versionId): ?ResultVersionData
    {
        $version = $this->query()->whereKey($versionId)->lockForUpdate()->first();

        return $version instanceof ResultVersion ? $this->map($version) : null;
    }

    public function findByClientUuid(string $clientUuid): ?ResultVersionData
    {
        $version = $this->query()->where('client_uuid', $clientUuid)->first();

        return $version instanceof ResultVersion ? $this->map($version) : null;
    }

    public function get(int $versionId): ResultVersionData
    {
        return $this->find($versionId) ?? throw NotFoundException::for('result');
    }

    /**
     * @param  array<int, int>  $versionIds
     * @return array<int, ResultVersionData> Keyed by version id
     */
    public function many(array $versionIds): array
    {
        if ($versionIds === []) {
            return [];
        }

        return $this->mapAll($this->query()->whereIn('id', $versionIds)->get()->all());
    }

    /**
     * @return Builder<ResultVersion>
     */
    public function query(): Builder
    {
        return ResultVersion::query()
            ->with('entries')
            ->withCount([self::PHOTO_COUNT => $this->countsPhotos(...)]);
    }

    /**
     * @param  array<int, ResultVersion>  $versions
     * @return array<int, ResultVersionData> Keyed by version id, in the order given
     */
    public function mapAll(array $versions): array
    {
        $mapped = [];

        foreach ($versions as $version) {
            $mapped[$version->id] = $this->map($version);
        }

        return $mapped;
    }

    /**
     * @return array<int, ResultEntryData>
     */
    public function entries(ResultVersion $version): array
    {
        $entries = [];

        foreach ($version->entries as $entry) {
            $entries[] = new ResultEntryData(
                eventEntryId: $entry->event_entry_id,
                status: $entry->status,
                rank: $entry->rank,
                rawScoreThousandths: $entry->raw_score === null ? null : RawScore::fromStored((string) $entry->raw_score),
                periodScores: $entry->period_scores === null ? null : array_values(array_filter($entry->period_scores, is_int(...))),
            );
        }

        return $entries;
    }

    public function map(ResultVersion $version): ResultVersionData
    {
        $received = $version->getAttribute('photos_received');

        return new ResultVersionData(
            id: $version->id,
            eventId: $version->event_id,
            roundId: $version->round_id,
            versionNumber: $version->version_number,
            state: $version->state,
            corrected: $version->corrected,
            clientUuid: $version->client_uuid,
            createdBy: $version->created_by,
            remarks: $version->remarks,
            clientCreatedAt: $version->client_created_at,
            photosExpected: $version->photos_expected,
            photosReceived: is_numeric($received) ? (int) $received : 0,
            reopenedFromId: $version->reopened_from_id,
            submittedAt: $version->submitted_at,
            approvedAt: $version->approved_at,
            releaseAt: $version->release_at,
            publishedAt: $version->published_at,
            lockedAt: $version->locked_at,
            entries: $this->entries($version),
        );
    }

    /**
     * @param  Builder<Attachment>  $attachments
     * @return Builder<Attachment>
     */
    private function countsPhotos(Builder $attachments): Builder
    {
        return $attachments->whereIn('kind', [AttachmentKind::ScoreSheet->value, AttachmentKind::LateEvidence->value]);
    }
}
