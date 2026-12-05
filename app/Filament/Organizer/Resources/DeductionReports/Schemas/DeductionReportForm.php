<?php

declare(strict_types=1);

namespace App\Filament\Organizer\Resources\DeductionReports\Schemas;

use App\Features\Standings\DTOs\DeductionReportData;
use App\Features\Standings\Enums\DeductionKind;
use App\Features\Standings\Enums\DeductionTarget;
use App\Features\Standings\Enums\ReportDirection;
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
use Filament\Forms\Components\ToggleButtons;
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
                ->description('Filing never deducts. COA reviews every report. An approved report on an event or a category total counts in the final deliberation. An approved report on a pageant segment lowers that segment score before the crown is built.')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    ToggleButtons::make('direction')
                        ->label('Kind of report')
                        ->options(ReportDirection::class)
                        ->default(ReportDirection::Deduction->value)
                        ->helperText('An addition report asks COA to add points to a team, for example War on Waste. COA reviews it like a deduction and it counts in the final deliberation.')
                        ->inline()
                        ->required()
                        ->live()
                        ->disabled(fn (string $operation): bool => $operation === 'edit')
                        ->dehydrated()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('target', DeductionTarget::Event->value);
                            $set('event_id', null);
                            $set('category_id', null);
                            $set('team_id', null);
                            $set('round_id', null);
                            $set('kind', DeductionKind::Fixed->value);
                        })
                        ->columnSpanFull(),
                    ToggleButtons::make('target')
                        ->label('Take the points from')
                        ->options(DeductionTarget::class)
                        ->default(DeductionTarget::Event->value)
                        ->hidden(fn (Get $get): bool => self::isAddition($get('direction')))
                        ->helperText('A category total deduction comes off the category points and the team total only, never off an event place or medal. Fixed points only.')
                        ->inline()
                        ->required()
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('event_id', null);
                            $set('category_id', null);
                            $set('team_id', null);
                            $set('round_id', null);
                            $set('kind', DeductionKind::Fixed->value);
                        })
                        ->columnSpanFull(),
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn (): array => $names->reportableCategories(EditionScope::current()->id ?? 0))
                        ->visible(fn (Get $get): bool => self::isCategory($get('target')))
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (Set $set): mixed => $set('team_id', null)),
                    Select::make('event_id')
                        ->label('Event')
                        ->options(fn (Get $get): array => self::isAddition($get('direction')) ? $names->additionEvents(EditionScope::current()->id ?? 0) : $names->reportableEvents(EditionScope::current()->id ?? 0))
                        ->hidden(fn (Get $get): bool => self::isCategory($get('target')))
                        ->placeholder(fn (Get $get): ?string => self::isAddition($get('direction')) ? 'Whole edition (team total)' : null)
                        ->helperText(fn (Get $get): ?string => self::isAddition($get('direction')) ? 'Optional. Leave empty to add the points to the team total only.' : null)
                        ->required(fn (Get $get): bool => ! self::isAddition($get('direction')))
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (Set $set): void {
                            $set('team_id', null);
                            $set('round_id', null);
                            $set('kind', DeductionKind::Fixed->value);
                        }),
                    Select::make('team_id')
                        ->label(fn (Get $get): string => self::isAddition($get('direction')) ? 'Team' : 'Offending team')
                        ->options(fn (Get $get): array => self::teamOptions($names, $get))
                        ->disabled(fn (Get $get): bool => ! self::isAddition($get('direction')) && ! is_numeric($get(self::isCategory($get('target')) ? 'category_id' : 'event_id')))
                        ->helperText(fn (Get $get): string => self::isCategory($get('target')) ? 'Teams with an entry in a scored event of the category.' : 'Teams with an entry in the event.')
                        ->required()
                        ->searchable()
                        ->native(false),
                    Select::make('round_id')
                        ->label('Round')
                        ->options(fn (Get $get): array => is_numeric($get('event_id')) ? $names->roundsOf((int) $get('event_id')) : [])
                        ->placeholder('Whole event')
                        ->hidden(fn (Get $get): bool => self::isCategory($get('target')) || self::isAddition($get('direction')))
                        ->helperText('Optional. Pick the round when the infraction happened during one. The deduction still comes off the team points in the event.')
                        ->native(false),
                    DateTimePicker::make('occurred_at')
                        ->label(fn (Get $get): string => self::isAddition($get('direction')) ? 'Time it was earned' : 'Time of the infraction')
                        ->timezone(DisplayTimezone::name())
                        ->maxDate(fn (Clock $clock): string => $clock->now()->toDateTimeString())
                        ->seconds(false)
                        ->native(false)
                        ->displayFormat('M j, Y g:i A')
                        ->helperText('Philippine time, as shown on the photo.')
                        ->required(),
                    Select::make('kind')
                        ->label('Kind of deduction')
                        ->options(DeductionKind::class)
                        ->default(DeductionKind::Fixed->value)
                        ->visible(fn (Get $get): bool => ! self::isAddition($get('direction')) && is_numeric($get('event_id')) && $names->isSegment((int) $get('event_id')))
                        ->helperText('Points per judge come off each judge total, so under the average method they lower the segment score by the same points. A percent comes off the segment score before any deduction.')
                        ->required()
                        ->native(false)
                        ->live(),
                    TextInput::make('points')
                        ->label(fn (Get $get): string => self::isAddition($get('direction')) ? 'Points added' : (self::isKind($get('kind'), DeductionKind::PerJudge) ? 'Points per judge' : 'Points to deduct'))
                        ->prefix(fn (Get $get): string => self::isAddition($get('direction')) ? '+' : '-')
                        ->placeholder('2.5')
                        ->helperText('One decimal place at most. COA may not deduct more than the team scored in the event or the category.')
                        ->hidden(fn (Get $get): bool => self::isKind($get('kind'), DeductionKind::Percent))
                        ->required()
                        ->regex('/^\d{1,5}(\.\d)?$/'),
                    TextInput::make('percent')
                        ->label('Percent of the segment score')
                        ->suffix('%')
                        ->placeholder('5')
                        ->helperText('From 0.01 to 100, two decimal places at most. Add up the days for a per-day sanction, for example 2 days at 2 percent is 4.')
                        ->visible(fn (Get $get): bool => self::isKind($get('kind'), DeductionKind::Percent))
                        ->required()
                        ->regex('/^\d{1,3}(\.\d{1,2})?$/'),
                    TextInput::make('guideline_article')
                        ->label(fn (Get $get): string => self::isAddition($get('direction')) ? 'Title' : 'Guideline article')
                        ->placeholder(fn (Get $get): string => self::isAddition($get('direction')) ? 'War on Waste' : 'Art. IV, Sec. 2')
                        ->minLength(fn (Get $get): int => self::isAddition($get('direction')) ? 3 : 1)
                        ->required()
                        ->maxLength(DeductionReportData::MAXIMUM_ARTICLE_LENGTH),
                    Textarea::make('note')
                        ->label(fn (Get $get): string => self::isAddition($get('direction')) ? 'Reason' : 'What happened')
                        ->placeholder('Members of the team practised in the covered court at 9:40 PM, after the 9:00 PM curfew in the Hip-Hop guidelines.')
                        ->required()
                        ->minLength(DeductionReportData::MINIMUM_NOTE_LENGTH)
                        ->maxLength(fn (Get $get): int => self::isAddition($get('direction')) ? 500 : DeductionReportData::MAXIMUM_NOTE_LENGTH)
                        ->rows(4)
                        ->columnSpanFull(),
                ]),
            Section::make('Evidence photos')
                ->description('Photos are optional for an addition. They stay private to SSG and COA. Location data is removed when they are saved.')
                ->icon(Heroicon::OutlinedCamera)
                ->schema([
                    FileUpload::make('photos')
                        ->label('Photos')
                        ->multiple()
                        ->image()
                        ->acceptedFileTypes(array_keys(PhotoStore::PHOTO_TYPES))
                        ->maxSize(intdiv(PhotoStore::MAX_BYTES, 1024))
                        ->minFiles(fn (string $operation, Get $get): int => $operation === 'create' && ! self::isAddition($get('direction')) ? DeductionReportData::MINIMUM_PHOTOS : 0)
                        ->maxFiles(DeductionReportData::MAXIMUM_PHOTOS)
                        ->storeFiles(false)
                        ->panelLayout('grid')
                        ->required(fn (string $operation, Get $get): bool => $operation === 'create' && ! self::isAddition($get('direction')))
                        ->helperText(fn (string $operation): string => 'JPEG or WebP from the phone gallery, 1 to 3 photos of at most 1.5 MB each.'.($operation === 'edit' ? ' Leave empty to keep the current photos, or upload new ones to replace all of them.' : '')),
                ]),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private static function teamOptions(DeductionReportNames $names, Get $get): array
    {
        if (self::isAddition($get('direction'))) {
            return is_numeric($get('event_id')) ? $names->teamsOf((int) $get('event_id')) : $names->teamsOfEdition(EditionScope::current()->id ?? 0);
        }

        if (self::isCategory($get('target'))) {
            return is_numeric($get('category_id')) ? $names->teamsOfCategory(EditionScope::current()->id ?? 0, (int) $get('category_id')) : [];
        }

        return is_numeric($get('event_id')) ? $names->teamsOf((int) $get('event_id')) : [];
    }

    private static function isAddition(mixed $state): bool
    {
        return $state === ReportDirection::Addition || $state === ReportDirection::Addition->value;
    }

    private static function isCategory(mixed $state): bool
    {
        return $state === DeductionTarget::Category || $state === DeductionTarget::Category->value;
    }

    private static function isKind(mixed $state, DeductionKind $kind): bool
    {
        return $state === $kind || $state === $kind->value;
    }
}
