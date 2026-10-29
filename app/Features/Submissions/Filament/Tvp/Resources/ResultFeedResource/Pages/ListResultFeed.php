<?php

declare(strict_types=1);

namespace App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource\Pages;

use App\Features\Submissions\Filament\Support\ListResultsBase;
use App\Features\Submissions\Filament\Tvp\Resources\ResultFeedResource;

final class ListResultFeed extends ListResultsBase
{
    public const string TITLE = 'Live feed';

    protected static string $resource = ResultFeedResource::class;

    protected static ?string $title = self::TITLE;

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }
}
