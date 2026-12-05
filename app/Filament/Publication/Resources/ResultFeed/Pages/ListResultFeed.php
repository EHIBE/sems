<?php

declare(strict_types=1);

namespace App\Filament\Publication\Resources\ResultFeed\Pages;

use App\Features\Reporting\Enums\ReportKind;
use App\Features\Submissions\Models\ResultVersion;
use App\Filament\Components\Actions\ExportTableAction;
use App\Filament\Components\Pages\ListResultsBase;
use App\Filament\Publication\Resources\ResultFeed\ResultFeedResource;
use Filament\Actions\Action;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Collection;

final class ListResultFeed extends ListResultsBase
{
    public const string TITLE = 'Live feed';

    protected static string $resource = ResultFeedResource::class;

    protected static ?string $title = self::TITLE;

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make(ResultVersion::UNVERIFIED_NOTE)
                ->description('Some results listed here are not approved yet. Mark them unverified when you share them.')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->warning()
                ->visible(fn (): bool => $this->listsUnverified()),
            $this->getTabsContentComponent(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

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

    private function listsUnverified(): bool
    {
        $records = $this->getTableRecords();
        $items = $records instanceof Collection ? $records->all() : $records->items();

        return array_any($items, static fn (mixed $item): bool => $item instanceof ResultVersion && ResultVersion::isUnverifiedVersion($item));
    }
}
