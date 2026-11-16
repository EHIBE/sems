<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\ResultFeed\Pages;

use App\Features\Reporting\Enums\ReportKind;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Pages\ListResultsBase;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use Filament\Actions\Action;

final class ListResultFeed extends ListResultsBase
{
    public const string TITLE = 'Live feed';

    protected static string $resource = ResultFeedResource::class;

    protected static ?string $title = self::TITLE;

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [ExportTableAction::make()->report(ReportKind::ResultFeed)];
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }
}
