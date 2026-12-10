<?php

declare(strict_types=1);

namespace App\Features\Settings\Models\Traits\Forms;

use App\Features\Settings\DTOs\UploadDocumentData;
use App\Features\Settings\Enums\DocumentPanel;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;

trait DocumentFormTrait
{
    /**
     * @return array<int, Component>
     */
    public static function getForm(bool $withPanel): array
    {
        return [
            TextInput::make('title')
                ->label('Title')
                ->placeholder('Official guidelines 2026')
                ->required()
                ->trim()
                ->maxLength(UploadDocumentData::TITLE_MAX_LENGTH),
            ...($withPanel ? [self::panelSelect()] : []),
            FileUpload::make('file')
                ->label('PDF file')
                ->acceptedFileTypes(['application/pdf'])
                ->maxSize(intdiv(UploadDocumentData::MAX_BYTES, 1024))
                ->storeFiles(false)
                ->required()
                ->helperText(sprintf('PDF only, at most %d MB.', UploadDocumentData::MAX_MEGABYTES)),
        ];
    }

    private static function panelSelect(): Select
    {
        return Select::make('panel')
            ->label('Show in')
            ->options(collect(DocumentPanel::cases())->mapWithKeys(static fn (DocumentPanel $panel): array => [$panel->value => $panel->label()])->all())
            ->helperText('Only staff of this panel, and the administrators, can open the manual.')
            ->required();
    }
}
