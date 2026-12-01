<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Schemas;

use App\Features\Standings\DTOs\DeductionReportData;
use App\Filament\Components\Queries\DeductionReportNames;
use App\Filament\Components\Queries\EditionScope;
use App\Filament\Components\Support\DisplayTimezone;
use App\Shared\Media\PhotoStore;
use App\Shared\Support\Clock;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

final class DeductionReportForm
{
    public static function configure(Schema $schema): Schema
    {
        $names = resolve(DeductionReportNames::class);

        return $schema->columns(1)->components([
            Section::make('Infraction')
                ->description('Filing never deducts. COA reviews every report and only an approved one counts, in the final deliberation.')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Select::make('event_id')
                        ->label('Event')
                        ->options(fn (): array => $names->reportableEvents(EditionScope::current()->id ?? 0))
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('team_id', null);
                            $set('round_id', null);
                        }),
                    Select::make('team_id')
                        ->label('Offending team')
                        ->options(fn (Get $get): array => is_numeric($get('event_id')) ? $names->teamsOf((int) $get('event_id')) : [])
                        ->disabled(fn (Get $get): bool => ! is_numeric($get('event_id')))
                        ->helperText('Teams with an entry in the event.')
                        ->required()
                        ->searchable()
                        ->native(false),
                    Select::make('round_id')
                        ->label('Round')
                        ->options(fn (Get $get): array => is_numeric($get('event_id')) ? $names->roundsOf((int) $get('event_id')) : [])
                        ->placeholder('Whole event')
                        ->helperText('Optional. Pick the round when the infraction happened during one. The deduction still comes off the team points in the event.')
                        ->native(false),
                    DateTimePicker::make('occurred_at')
                        ->label('Time of the infraction')
                        ->timezone(DisplayTimezone::name())
                        ->maxDate(fn (Clock $clock): string => $clock->now()->toDateTimeString())
                        ->seconds(false)
                        ->native(false)
                        ->displayFormat('M j, Y g:i A')
                        ->helperText('Philippine time, as shown on the photo.')
                        ->required(),
                    TextInput::make('points')
                        ->label('Points to deduct')
                        ->prefix('-')
                        ->placeholder('2.5')
                        ->helperText('One decimal place at most. COA may not deduct more than the team scored in the event.')
                        ->required()
                        ->regex('/^\d{1,5}(\.\d)?$/'),
                    TextInput::make('guideline_article')
                        ->label('Guideline article')
                        ->placeholder('Art. IV, Sec. 2')
                        ->required()
                        ->maxLength(DeductionReportData::MAXIMUM_ARTICLE_LENGTH),
                    Textarea::make('note')
                        ->label('What happened')
                        ->placeholder('Members of the team practised in the covered court at 9:40 PM, after the 9:00 PM curfew in the Hip-Hop guidelines.')
                        ->required()
                        ->minLength(DeductionReportData::MINIMUM_NOTE_LENGTH)
                        ->maxLength(DeductionReportData::MAXIMUM_NOTE_LENGTH)
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
            Section::make('Evidence photos')
                ->description('Photos stay private to SSG and COA. Location data is removed when they are saved.')
                ->icon(Heroicon::OutlinedCamera)
                ->schema([
                    FileUpload::make('photos')
                        ->label('Photos')
                        ->multiple()
                        ->image()
                        ->acceptedFileTypes(array_keys(PhotoStore::PHOTO_TYPES))
                        ->maxSize(intdiv(PhotoStore::MAX_BYTES, 1024))
                        ->minFiles(fn (string $operation): int => $operation === 'create' ? DeductionReportData::MINIMUM_PHOTOS : 0)
                        ->maxFiles(DeductionReportData::MAXIMUM_PHOTOS)
                        ->storeFiles(false)
                        ->panelLayout('grid')
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->helperText(fn (string $operation): string => 'JPEG or WebP from the phone gallery, 1 to 3 photos of at most 1.5 MB each.'.($operation === 'edit' ? ' Leave empty to keep the current photos, or upload new ones to replace all of them.' : '')),
                ]),
        ]);
    }
}
