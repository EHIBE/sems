<?php

declare(strict_types=1);

namespace App\Filament\Components\Resources;

use App\Features\Settings\Actions\DeleteDocumentAction;
use App\Features\Settings\Actions\RenameDocumentAction;
use App\Features\Settings\DTOs\UploadDocumentData;
use App\Features\Settings\Models\Document;
use App\Filament\Components\Actions\RowActionGroup;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * @extends \Filament\Resources\Resource<Document>
 */
abstract class DocumentResourceBase extends Resource
{
    protected static ?string $model = Document::class;

    protected static ?string $slug = 'documents';

    protected static ?string $modelLabel = 'document';

    protected static ?string $navigationLabel = 'Documents';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?int $navigationSort = 70;

    protected static bool $isGloballySearchable = false;

    /**
     * @return Builder<Document>
     */
    public static function getEloquentQuery(): Builder
    {
        return Document::visibleToQuery(parent::getEloquentQuery(), PanelActor::current());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns(Document::getTableSchema())
            ->defaultSort('created_at', 'desc')
            ->defaultPaginationPageOption(25)
            ->paginationPageOptions([25, 50])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading('No documents yet')
            ->emptyStateDescription('Guidelines and manuals that staff can open appear here.')
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->url(fn (Document $record): string => route(Document::SHOW_ROUTE, ['document' => $record->id]))
                    ->openUrlInNewTab(),
                RowActionGroup::make([
                    self::makeRenameAction(),
                    self::makeDeleteAction(),
                ]),
            ]);
    }

    public static function makeRenameAction(): Action
    {
        return Action::make('rename')
            ->label('Rename')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (Document $record): bool => Gate::allows('update', $record))
            ->fillForm(fn (Document $record): array => ['title' => $record->title])
            ->schema([
                TextInput::make('title')
                    ->label('Title')
                    ->required()
                    ->trim()
                    ->maxLength(UploadDocumentData::TITLE_MAX_LENGTH),
            ])
            ->action(function (Document $record, array $data, RenameDocumentAction $rename): void {
                try {
                    $rename->execute(PanelActor::current(), $record->id, is_string($data['title'] ?? null) ? $data['title'] : '');
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return;
                }

                Notification::make()->success()->title('Document renamed')->send();
            });
    }

    public static function makeDeleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->visible(fn (Document $record): bool => Gate::allows('delete', $record))
            ->using(function (Document $record, DeleteDocumentAction $deleteDocument): bool {
                try {
                    $deleteDocument->execute(PanelActor::current(), $record->id);
                } catch (ProblemException $problemException) {
                    ProblemNotification::make($problemException)->send();

                    return false;
                }

                return true;
            });
    }
}
