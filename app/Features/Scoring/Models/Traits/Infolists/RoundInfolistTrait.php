<?php

declare(strict_types=1);

namespace App\Features\Scoring\Models\Traits\Infolists;

use App\Features\Events\DTOs\EntryData;
use App\Features\Events\Support\SessionRules;
use App\Features\Scoring\Models\Round;
use App\Filament\Components\Queries\RoundDetails;
use App\Filament\Components\Queries\RoundMatchups;
use App\Filament\Components\Support\DisplayTimezone;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

trait RoundInfolistTrait
{
    public static function getViewAction(): ViewAction
    {
        return ViewAction::make()
            ->label('View round')
            ->icon(Heroicon::OutlinedEye)
            ->slideOver()
            ->modalHeading(fn (Round $record): string => $record->name)
            ->schema(fn (Schema $schema, Round $record): Schema => $schema->record($record)->components(self::getInfolist()));
    }

    /**
     * @return array<int, Section>
     */
    public static function getInfolist(): array
    {
        return [
            Section::make('Matchup')
                ->description('Who plays in this round.')
                ->icon(Heroicon::OutlinedArrowsRightLeft)
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('matchup')
                        ->hiddenLabel()
                        ->weight(FontWeight::SemiBold)
                        ->columnSpanFull()
                        ->state(fn (Round $record, RoundMatchups $matchups): string => $matchups->text($record)),
                    self::sideGroup(1),
                    self::sideGroup(2),
                ]),
            Section::make('Round')
                ->description('How the round is judged and played.')
                ->icon(Heroicon::OutlinedQueueList)
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('kind')->label('Kind')->badge(),
                    TextEntry::make('format')->label('Format')->badge(),
                    TextEntry::make('sequence')->label('Sequence')->prefix('#'),
                ]),
            Section::make('Schedule')
                ->description('When and where, in Asia/Manila time.')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('day_number')
                        ->label('Day')
                        ->placeholder('Not set')
                        ->formatStateUsing(fn (mixed $state): string => is_numeric($state) ? 'Day '.rtrim(rtrim((string) $state, '0'), '.') : ''),
                    TextEntry::make('starts_at')
                        ->label('Starts')
                        ->icon(Heroicon::OutlinedClock)
                        ->placeholder('Not scheduled')
                        ->state(fn (Round $record): ?string => $record->starts_at === null ? null : DisplayTimezone::format($record->starts_at, 'D, M j, Y g:i A')),
                    TextEntry::make('venue')
                        ->label('Venue')
                        ->icon(Heroicon::OutlinedMapPin)
                        ->placeholder('Not set')
                        ->state(fn (Round $record, SessionRules $schedule): ?string => $record->venue_id === null ? null : ($schedule->venueOptions()[$record->venue_id] ?? null)),
                ]),
            Section::make('Result')
                ->description('The official result and how far the round has come.')
                ->icon(Heroicon::OutlinedFlag)
                ->columnSpanFull()
                ->visible(fn (RoundDetails $details): bool => $details->showsResults())
                ->schema([
                    TextEntry::make('result_state')
                        ->label('Result state')
                        ->badge()
                        ->placeholder('No result yet')
                        ->state(fn (Round $record, RoundDetails $details): ?string => $details->latestVersion($record)?->state->label())
                        ->color(fn (Round $record, RoundDetails $details): string => $details->latestVersion($record)?->state->getColor() ?? 'gray'),
                    TextEntry::make('official_result')
                        ->label('Official result')
                        ->placeholder('No official result yet')
                        ->listWithLineBreaks()
                        ->state(fn (Round $record, RoundDetails $details): array => $details->resultLines($record)),
                    TextEntry::make('judged_progress')
                        ->label('Judging progress')
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->visible(fn (Round $record, RoundDetails $details): bool => $details->judgedProgress($record) !== null)
                        ->state(fn (Round $record, RoundDetails $details): ?string => $details->judgedProgress($record)),
                ]),
            Section::make('Links to other rounds')
                ->description('Where the teams of this round come from and go to.')
                ->icon(Heroicon::OutlinedArrowPath)
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('fed_by')
                        ->label('Fed by')
                        ->placeholder('No source rounds')
                        ->listWithLineBreaks()
                        ->state(fn (Round $record, RoundDetails $details): array => $details->fedBy($record)),
                    TextEntry::make('feeds')
                        ->label('Feeds')
                        ->placeholder('Feeds no round')
                        ->listWithLineBreaks()
                        ->state(fn (Round $record, RoundDetails $details): array => $details->feeds($record)),
                ]),
        ];
    }

    private static function sideGroup(int $side): Group
    {
        return Group::make([
            ImageEntry::make('side_'.$side.'_logo')
                ->hiddenLabel()
                ->circular()
                ->imageSize(56)
                ->visible(fn (Round $record, RoundMatchups $matchups): bool => self::sideLogo($record, $matchups, $side) !== null)
                ->state(fn (Round $record, RoundMatchups $matchups): ?string => self::sideLogo($record, $matchups, $side)),
            TextEntry::make('side_'.$side.'_team')
                ->hiddenLabel()
                ->weight(FontWeight::SemiBold)
                ->state(fn (Round $record, RoundMatchups $matchups): string => self::sideOf($record, $matchups, $side)['label'] ?? ''),
            TextEntry::make('side_'.$side.'_squad')
                ->hiddenLabel()
                ->color('gray')
                ->visible(fn (Round $record, RoundMatchups $matchups): bool => (self::sideOf($record, $matchups, $side)['entry'] ?? null) instanceof EntryData)
                ->state(fn (Round $record, RoundMatchups $matchups): string => self::sideOf($record, $matchups, $side)['entry']->squadName ?? ''),
        ])->visible(fn (Round $record, RoundMatchups $matchups): bool => self::sideOf($record, $matchups, $side) !== null);
    }

    /**
     * @return array{side: int, label: string, entry: EntryData|null}|null
     */
    private static function sideOf(Round $round, RoundMatchups $matchups, int $side): ?array
    {
        return array_find($matchups->sidesOf($round), static fn (array $candidate): bool => $candidate['side'] === $side);
    }

    private static function sideLogo(Round $round, RoundMatchups $matchups, int $side): ?string
    {
        $logo = self::sideOf($round, $matchups, $side)['entry']->logoUrl ?? null;

        return $logo === null ? null : url($logo);
    }
}
