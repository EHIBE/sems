<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\ResultFeed\Pages;

use App\Filament\Components\Pages\ListResultsBase;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;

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
