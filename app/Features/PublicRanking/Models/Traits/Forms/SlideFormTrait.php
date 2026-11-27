<?php

declare(strict_types=1);

namespace App\Features\PublicRanking\Models\Traits\Forms;

use App\Features\PublicRanking\DTOs\SlideData;
use App\Features\PublicRanking\Enums\SlideKind;
use App\Features\PublicRanking\Models\Slide;
use App\Shared\Media\PhotoStore;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;

trait SlideFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Slide')
                ->description('Shown full screen on the venue TV in TV mode. Organizer slides are images you design elsewhere, such as an advertisement or a sponsor graphic.')
                ->icon(Heroicon::OutlinedTv)
                ->schema([
                    Text::make(fn (?Slide $record): string => sprintf('%s is a built-in slide. SEMS fills its content, so only its duration can change.', $record?->kind->label() ?? ''))
                        ->visible(fn (?Slide $record): bool => self::isBuiltInRecord($record)),
                    FileUpload::make('image')
                        ->label('Image')
                        ->image()
                        ->acceptedFileTypes(array_keys(PhotoStore::LOGO_TYPES))
                        ->maxSize(intdiv(PhotoStore::MAX_BYTES, 1024))
                        ->storeFiles(false)
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText(fn (string $operation): string => 'PNG, JPEG or WebP, at most 1.5 MB. Design it at 1920 by 1080 pixels so it fills the screen.'.($operation === 'edit' ? ' Leave empty to keep the current image.' : ''))
                        ->hidden(fn (?Slide $record): bool => self::isBuiltInRecord($record)),
                    TextInput::make('image_alt')
                        ->label('Alt text')
                        ->placeholder('Campus bookstore sale, 20 percent off all supplies')
                        ->helperText('Describe what the image says for people who cannot see it.')
                        ->required()
                        ->trim()
                        ->maxLength(SlideData::ALT_MAX_LENGTH)
                        ->hidden(fn (?Slide $record): bool => self::isBuiltInRecord($record)),
                    TextInput::make('duration_seconds')
                        ->label('Duration in seconds')
                        ->integer()
                        ->minValue(SlideData::MIN_SECONDS)
                        ->maxValue(SlideData::MAX_SECONDS)
                        ->placeholder(fn (?Slide $record): string => (string) ($record->kind ?? SlideKind::Image)->defaultSeconds())
                        ->helperText(fn (?Slide $record): string => sprintf('From %d to %d. Leave empty for the default of %d seconds.', SlideData::MIN_SECONDS, SlideData::MAX_SECONDS, ($record->kind ?? SlideKind::Image)->defaultSeconds())),
                ]),
        ];
    }

    private static function isBuiltInRecord(?Slide $record): bool
    {
        return $record instanceof Slide && $record->kind->isBuiltIn();
    }
}
