<?php

declare(strict_types=1);

namespace App\Features\Standings\Support;

use App\Features\Standings\Models\DeductionReport;
use App\Features\Standings\Models\DeductionReportPhoto;
use App\Shared\Media\PhotoStore;
use App\Shared\Media\StoredPhoto;
use Closure;
use Illuminate\Database\Connection;
use Throwable;

final readonly class DeductionReportPhotos
{
    public const string DIRECTORY = 'deductions/evidence';

    public function __construct(
        private PhotoStore $photos,
        private Connection $database,
    ) {}

    /**
     * Stores every photo, then runs the write. Any failure deletes the files stored so far, so no file outlives a rolled back row.
     *
     * @template TResult
     *
     * @param  list<string>  $photos
     * @param  Closure(list<StoredPhoto>): TResult  $write
     * @return TResult
     */
    public function storing(int $editionId, array $photos, Closure $write): mixed
    {
        $stored = [];

        try {
            foreach ($photos as $bytes) {
                $stored[] = $this->photos->store($bytes, self::DIRECTORY.'/'.$editionId);
            }

            return $write($stored);
        } catch (Throwable $throwable) {
            foreach ($stored as $photo) {
                $this->photos->delete($photo->disk, $photo->path);
            }

            throw $throwable;
        }
    }

    /**
     * @param  list<StoredPhoto>  $stored
     */
    public function attach(DeductionReport $report, array $stored): void
    {
        foreach ($stored as $photo) {
            DeductionReportPhoto::query()->create([
                'deduction_report_id' => $report->id,
                'disk' => $photo->disk,
                'path' => $photo->path,
                'mime' => $photo->mime,
                'size' => $photo->size,
                'sha256' => $photo->sha256,
            ]);
        }
    }

    public function detachAll(DeductionReport $report): void
    {
        $this->forget(DeductionReportPhoto::query()->where('deduction_report_id', $report->id)->get(['id', 'disk', 'path'])->all());
    }

    /**
     * @param  list<int>  $reportIds
     */
    public function detachReports(array $reportIds): void
    {
        $this->forget(DeductionReportPhoto::query()->whereIn('deduction_report_id', $reportIds)->get(['id', 'disk', 'path'])->all());
    }

    /**
     * @param  array<int, DeductionReportPhoto>  $rows
     */
    private function forget(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        DeductionReportPhoto::query()->whereKey(array_map(static fn (DeductionReportPhoto $row): int => $row->id, $rows))->delete();

        $this->database->afterCommit(function () use ($rows): void {
            foreach ($rows as $row) {
                $this->photos->delete($row->disk, $row->path);
            }
        });
    }
}
