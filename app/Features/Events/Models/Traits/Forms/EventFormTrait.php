<?php

declare(strict_types=1);

namespace App\Features\Events\Models\Traits\Forms;

use App\Features\Directory\Contracts\CategoryList;
use App\Features\Events\Contracts\EventResultGuard;
use App\Features\Events\DTOs\MatchSettingsData;
use App\Features\Events\Enums\CompetitionFormat;
use App\Features\Events\Enums\PeriodWinnerRule;
use App\Features\Events\Enums\SideLabels;
use App\Features\Events\Models\Event;
use App\Filament\Components\Labels\EventLabels;
use App\Shared\Settings\BrandingLabel;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    Toggle::make('is_pageant')
                        ->label('Pageant (has segments)')
                        ->default(false)
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set): void {
                            if ($state) {
                                $set('is_judged', false);
                                $set('competition_format', CompetitionFormat::FinalRankingOnly->value);
                            }
                        })
                        ->hidden(fn (?Event $record): bool => self::isSegmentRecord($record))
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::isPolicyLocked($record) || self::hasResults($record, $results) || self::hasSegments($record))
                        ->dehydrated()
                        ->helperText(fn (?Event $record): string => self::lockedHint($record) ?? (self::hasSegments($record) ? 'Remove the segments first to turn this off.' : "A pageant is one event made of weighted segments, such as Hiyas ng NDDU. Each segment is judged and approved on its own, and only the pageant's final ranking counts toward the standings."))
                        ->columnSpanFull(),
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
                        ->disabled(fn (?Event $record, EventResultGuard $results, Get $get): bool => self::isPolicyLocked($record) || self::hasResults($record, $results) || self::isSegmentRecord($record) || $get('is_pageant') === true)
                        ->dehydrated()
                        ->live()
                        ->helperText(fn (?Event $record, EventResultGuard $results, Get $get): string => self::lockedHint($record) ?? (self::hasResults($record, $results) ? 'Locked: this event already has results.' : ($get('is_pageant') === true ? 'A pageant is not judged itself. Its segments are judged and always use Final ranking only.' : 'A judged event always uses Final ranking only. For the other formats, build the rounds on the Bracket page.'))),
                    Toggle::make('has_grand_final_reset')
                        ->label('Grand Final Reset')
                        ->default(true)
                        ->visible(fn (Get $get): bool => self::formatOf($get) === CompetitionFormat::DoubleElimination)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText(fn (?Event $record, EventResultGuard $results): string => self::hasResults($record, $results) ? 'Locked: this event already has results.' : 'On: when the losers champion wins the Grand Final, a second Grand Final decides first place. Off: the Grand Final alone decides first and second, as in Debate. Rebuild the bracket after a change.'),
                ]),
            Section::make('Match scores')
                ->columnSpanFull()
                ->description('The score of each period of a match, such as sets, games, quarters or innings. Volunteers enter them, and the winner is filled in from them. Staff and The Voice see them; the public site never does.')
                ->icon(Heroicon::OutlinedSquares2x2)
                ->columns(2)
                ->hidden(fn (?Event $record, Get $get): bool => self::isSegmentRecord($record) || $get('is_pageant') === true || $get('is_judged') === true)
                ->schema([
                    TextInput::make('period_count')
                        ->label('Periods per match')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(MatchSettingsData::MAX_PERIODS)
                        ->default(0)
                        ->required()
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            if (self::periodCountOf($get) > 0 && ! is_numeric($get('final_period_count'))) {
                                $set('final_period_count', self::periodCountOf($get));
                            }
                        })
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText('0 keeps the single score per side. Volleyball 3, basketball 4, pickleball 4.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('final_period_count')
                        ->label('Periods in the final')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(MatchSettingsData::MAX_PERIODS)
                        ->visible(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->required(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText('For the match that decides first place: the Final, the Grand Final and its reset. Volleyball 5.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('period_label')
                        ->label('Period name')
                        ->maxLength(MatchSettingsData::MAX_LABEL_LENGTH)
                        ->datalist(['Set', 'Game', 'Quarter', 'Inning', 'Half'])
                        ->visible(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->required(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->placeholder('Set')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    TextInput::make('extra_period_label')
                        ->label('Extra period name')
                        ->maxLength(MatchSettingsData::MAX_LABEL_LENGTH)
                        ->datalist(['DreamBreaker', 'Overtime', 'Extra inning'])
                        ->visible(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->helperText('Optional. One extra period to break a tie, such as the pickleball DreamBreaker. Leave empty for none.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Radio::make('period_winner_rule')
                        ->label('Who wins the match')
                        ->options(PeriodWinnerRule::class)
                        ->default(PeriodWinnerRule::MostPeriodsWon->value)
                        ->visible(fn (Get $get): bool => self::periodCountOf($get) > 0)
                        ->disabled(fn (?Event $record, EventResultGuard $results): bool => self::hasResults($record, $results))
                        ->dehydrated()
                        ->columnSpanFull(),
                ]),
            Section::make('Side labels')
                ->columnSpanFull()
                ->description('How the two sides of a match are named on the volunteer match form, the bracket, the review page, exports and Telegram. Debate uses Government and Opposition.')
                ->icon(Heroicon::OutlinedUsers)
                ->hidden(fn (?Event $record, Get $get): bool => self::isSegmentRecord($record) || $get('is_pageant') === true || $get('is_judged') === true)
                ->schema([
                    Radio::make('side_labels')
                        ->label('Side labels')
                        ->options(SideLabels::class)
                        ->default(SideLabels::HomeAndAway->value)
                        ->required()
                        ->dehydrated(),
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
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record) || self::isSegmentRecord($record))
                        ->dehydrated()
                        ->helperText(fn (?Event $record): string => self::isSegmentRecord($record) ? 'A segment is always scored. Only its pageant adds points to the standings.' : 'Scored events add points to the standings.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Toggle::make('is_judged')
                        ->label('Judged')
                        ->default(false)
                        ->disabled(fn (?Event $record, EventResultGuard $results, Get $get): bool => self::isPolicyLocked($record) || self::hasResults($record, $results) || $get('is_pageant') === true)
                        ->dehydrated()
                        ->helperText(fn (?Event $record, EventResultGuard $results, Get $get): string => self::lockedHint($record) ?? (self::hasResults($record, $results) ? 'Locked: this event already has results.' : ($get('is_pageant') === true ? 'A pageant is not judged itself. Its segments are.' : (self::isSegmentRecord($record) ? 'Judged: judges score this segment. Not judged: COA enters a score from 0 to 100 per candidate from the tally sheet.' : 'Judged events collect scores from judges.'))))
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
                    Toggle::make('one_place_per_college')
                        ->label('One place per college')
                        ->default(false)
                        ->hidden(fn (?Event $record): bool => self::isSegmentRecord($record))
                        ->disabled(fn (?Event $record): bool => self::isPolicyLocked($record))
                        ->dehydrated()
                        ->helperText(fn (?Event $record): string => self::lockedHint($record) ?? 'For events with several entries per college, such as chess. Only the best entry of each college keeps its place and points, and the colleges below move up. Changes nothing when every college has one entry.')
                        ->columnSpanFull(),
                ]),
            Section::make('Visibility')
                ->columnSpanFull()
                ->description('Whether the public schedule shows this event as open, and whether its results ever reach the public page.')
                ->icon(Heroicon::OutlinedEye)
                ->columns(2)
                ->schema([
                    Toggle::make('is_open_to_public')
                        ->label('Open to the public')
                        ->default(true)
                        ->dehydrated()
                        ->helperText('When off, the public schedule shows this event as Closed to the public.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                    Toggle::make('releases_results')
                        ->label('Release results on the public page')
                        ->default(true)
                        ->live()
                        ->hidden(fn (?Event $record): bool => self::isSegmentRecord($record))
                        ->dehydrated()
                        ->helperText('When off, the results are never shown on the public site. The points still count toward the standings.')
                        ->columnSpan(['default' => 2, 'md' => 1]),
                ]),
            Section::make('Release')
                ->columnSpanFull()
                ->description('When approved results of this event reach the public page.')
                ->icon(Heroicon::OutlinedClock)
                ->columns(2)
                ->schema([
                    Text::make(fn (?Event $record): string => self::isSegmentRecord($record) ? 'A segment is never released on its own. Only the final ranking of its pageant is released.' : 'The results of this event are never released on the public page.')
                        ->visible(fn (?Event $record, Get $get): bool => self::isSegmentRecord($record) || $get('releases_results') === false)
                        ->columnSpanFull(),
                    TextInput::make('release_delay_override')
                        ->label('Release delay override')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->maxValue(65535)
                        ->suffix('minutes')
                        ->placeholder('Edition default')
                        ->visible(fn (?Event $record, Get $get): bool => ! self::isSegmentRecord($record) && $get('releases_results') !== false)
                        ->helperText('Leave empty to use the delay of the edition.')
                        ->columnSpanFull(),
                ]),
        ];
    }

    private static function formatOf(Get $get): ?CompetitionFormat
    {
        $format = $get('competition_format');

        return $format instanceof CompetitionFormat ? $format : (is_string($format) ? CompetitionFormat::tryFrom($format) : null);
    }

    private static function periodCountOf(Get $get): int
    {
        $count = $get('period_count');

        return is_numeric($count) ? (int) $count : 0;
    }

    private static function isSegmentRecord(?Event $record): bool
    {
        return $record instanceof Event && $record->isSegment();
    }

    private static function hasSegments(?Event $record): bool
    {
        return $record instanceof Event && $record->is_pageant && $record->segments()->exists();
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
