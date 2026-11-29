<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Traits\Forms;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Models\Event;
use App\Filament\Components\Labels\EventLabels;
use App\Shared\Settings\BrandingLabel;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

trait EventFormTrait
{
    /**
     * @return array<int, Section>
     */
    public static function getForm(): array
    {
        return [
            Section::make('Identity')
                ->columnSpanFull()
                ->description('What the event is called and which category it belongs to.')
                ->icon(Heroicon::OutlinedTag)
                ->columns(2)
                ->schema([
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn (CategoryList $categories): array => self::categoryOptions($categories))
                        ->required()
                        ->searchable()
                        ->native(false)
                        ->prefixIcon(Heroicon::OutlinedTag)
                        ->placeholder('Choose a category')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->trim()
                        ->maxLength(255)
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->placeholder('For example, Basketball Men')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Competition format')
                ->columnSpanFull()
                ->description('How teams reach their final place: one final ranking, or a round robin or bracket that the system builds. The scoring format below then turns that place into points.')
                ->icon(Heroicon::OutlinedRectangleGroup)
                ->schema([
                    Radio::make('competition_format')
                        ->label('Competition format')
                        ->options(CompetitionFormat::class)
                        ->default(CompetitionFormat::FinalRankingOnly->value)
                        ->required()
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::isPolicyLocked($record) || self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText(fn (?Event $record, EventResultGuard $results): string => self::lockedHint($record) ?? (self::hasResults($record, $results) ? 'Locked: this event already has results.' : 'A judged event always uses Final ranking only. For the other formats, build the rounds on the Bracket page.')),
                ]),
            Section::make('Scoring policy')
                ->columnSpanFull()
                ->description('How the result of this event turns into points. These lock once a result is approved.')
                ->icon(Heroicon::OutlinedScale)
                ->columns(2)
                ->schema([
                    Toggle::make('is_scored')
                        ->label('Scored')
                        ->default(true)
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->helperText('Scored events add points to the standings.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Toggle::make('is_judged')
                        ->label('Judged')
                        ->default(false)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::isPolicyLocked($record) || self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText(fn (?Event $record, EventResultGuard $results): string => self::lockedHint($record) ?? (self::hasResults($record, $results) ? 'Locked: this event already has results.' : 'Judged events collect scores from judges.'))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('scoring_format')
                        ->label('Scoring format')
                        ->options(fn (?Event $record): array => EventLabels::scoringFormatOptions($record?->scoring_format))
                        ->default('rank_points')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedTrophy)
                        ->helperText(fn (?Event $record): string => self::lockedHint($record) ?? 'How the final place becomes points. Rank points: each place earns its row of the points table. Rubric: judges score criteria, and the totals rank the teams.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('round_rule')
                        ->label('Round combination rule')
                        ->options(EventLabels::roundRuleOptions())
                        ->default('none')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedCalculator)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('tie_policy')
                        ->label('Tie policy')
                        ->options(EventLabels::tiePolicyOptions())
                        ->default('average')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedScale)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Select::make('forfeit_policy')
                        ->label('Forfeit policy')
                        ->options(EventLabels::forfeitPolicyOptions())
                        ->default('close_gap')
                        ->required()
                        ->native(false)
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->prefixIcon(Heroicon::OutlinedArrowsUpDown)
                        ->helperText(fn (?Event $record): ?string => self::lockedHint($record))
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Release')
                ->columnSpanFull()
                ->description('When approved results of this event reach the public page.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema([
                    TextInput::make('release_delay_override')
                        ->label('Release delay override')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->suffix('minutes')
                        ->placeholder('Edition default')
                        ->helperText('Leave empty to use the delay of the edition.')
                        ->columnSpanFull(),
                ]),
        ];
    }

    private static function isPolicyLocked(?Event $record): bool
    {
        return $record instanceof Event && $record->hasApprovedResult();
    }

    private static function hasResults(?Event $record, EventResultGuard $results): bool
    {
        return $record instanceof Event && $results->hasResults($record->id);
    }

    private static function lockedHint(?Event $record): ?string
    {
        return self::isPolicyLocked($record) ? 'Locked: a result is already approved. Request a reopen from '.BrandingLabel::tabulator().' to change it.' : null;
    }
}
