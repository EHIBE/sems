<?php

declare(strict_types=1);

namespace App\Features\Submissions\Actions;

use App\Features\Events\Contracts\EventCatalog;
use App\Features\Submissions\Models\Attachment;
use App\Features\Submissions\Models\ForfeitReport;
use App\Features\Submissions\Models\ResultEntry;
use App\Features\Submissions\Models\ResultVersion;
use App\Shared\Media\PhotoStore;
use App\Shared\Rehearsal\PurgeOrder;
use App\Shared\Rehearsal\RehearsalPurger;
use Illuminate\Database\Connection;

#[PurgeOrder(20)]
final readonly class PurgeResultsAction implements RehearsalPurger
{
    private const int CHUNK_SIZE = 500;

    public function __construct(
        private EventCatalog $events,
        private PhotoStore $photos,
        private Connection $database,
    ) {}

    public function execute(int $editionId): void
    {
        foreach (array_chunk(array_values($this->events->allIdsForEdition($editionId)), self::CHUNK_SIZE) as $eventIds) {
            $this->purge($eventIds);
        }
    }

    /**
     * @param  list<int>  $eventIds
     */
    private function purge(array $eventIds): void
    {
        $versionIds = $this->versionIds($eventIds);
        $reportIds = $this->reportIds($eventIds);

        ResultVersion::query()->whereIn('event_id', $eventIds)->whereNotNull('reopened_from_id')->update(['reopened_from_id' => null]);

        $files = [...$this->removeAttachments('result_version_id', $versionIds), ...$this->removeAttachments('forfeit_report_id', $reportIds)];

        foreach (array_chunk($versionIds, self::CHUNK_SIZE) as $chunk) {
            ResultEntry::query()->whereIn('result_version_id', $chunk)->delete();
        }

        ForfeitReport::query()->whereIn('event_id', $eventIds)->delete();
        ResultVersion::query()->whereIn('event_id', $eventIds)->delete();

        $this->database->afterCommit(function () use ($files): void {
            foreach ($files as [$disk, $path]) {
                $this->photos->delete($disk, $path);
            }
        });
    }

    /**
     * @param  list<int>  $eventIds
     * @return list<int>
     */
    private function versionIds(array $eventIds): array
    {
        $ids = [];

        foreach (ResultVersion::query()->whereIn('event_id', $eventIds)->get(['id']) as $version) {
            $ids[] = $version->id;
        }

        return $ids;
    }

    /**
     * @param  list<int>  $eventIds
     * @return list<int>
     */
    private function reportIds(array $eventIds): array
    {
        $ids = [];

        foreach (ForfeitReport::query()->whereIn('event_id', $eventIds)->get(['id']) as $report) {
            $ids[] = $report->id;
        }

        return $ids;
    }

    /**
     * @param  list<int>  $parentIds
     * @return list<array{0: string, 1: string}>
     */
    private function removeAttachments(string $column, array $parentIds): array
    {
        $files = [];

        foreach (array_chunk($parentIds, self::CHUNK_SIZE) as $chunk) {
            foreach (Attachment::query()->whereIn($column, $chunk)->get(['id', 'disk', 'path']) as $attachment) {
                $files[] = [$attachment->disk, $attachment->path];
            }

            Attachment::query()->whereIn($column, $chunk)->delete();
        }

        return $files;
    }
}
