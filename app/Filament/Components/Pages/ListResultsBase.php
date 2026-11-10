<?php

declare(strict_types=1);

namespace App\Filament\Components\Pages;

use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Queries\ResultListingContext;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

abstract class ListResultsBase extends ListRecords
{
    public const int DEFAULT_PER_PAGE = 25;

    public const int MAX_PER_PAGE = 100;

    public function getTableRecordsPerPage(): int
    {
        $perPage = parent::getTableRecordsPerPage();

        if (! is_numeric($perPage) || (int) $perPage < 1) {
            return self::DEFAULT_PER_PAGE;
        }

        return min((int) $perPage, self::MAX_PER_PAGE);
    }

    /**
     * @return Collection<array-key, mixed>|Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>
     */
    public function getTableRecords(): Collection|Paginator|CursorPaginator
    {
        $records = parent::getTableRecords();

        resolve(ResultListingContext::class)->preload($this->versionsOf($records));

        return $records;
    }

    /**
     * @param  Collection<array-key, mixed>|Paginator<array-key, mixed>|CursorPaginator<array-key, mixed>  $records
     * @return list<ResultVersion>
     */
    private function versionsOf(Collection|Paginator|CursorPaginator $records): array
    {
        $items = $records instanceof Collection ? $records->all() : $records->items();
        $versions = [];

        foreach ($items as $item) {
            if ($item instanceof ResultVersion) {
                $versions[] = $item;
            }
        }

        return $versions;
    }
}
