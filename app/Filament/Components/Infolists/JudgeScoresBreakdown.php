<?php

declare(strict_types=1);

namespace App\Filament\Components\Infolists;

use App\Features\Events\DTOs\EntryData;
use App\Features\Judging\DTOs\CriterionData;
use App\Features\Judging\DTOs\JudgeBreakdownData;
use App\Features\Judging\DTOs\JudgeColumnData;
use App\Features\Judging\Support\FixedPoint;
use App\Features\Judging\Support\ProgressBoard;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Number;

final class JudgeScoresBreakdown
{
    private const string MISSING = 'Missing';

    private const string DROPPED = 'Dropped';

    /**
     * @return array<int, Component> The totals of every judge side by side, then the criterion scores of each judge
     */
    public static function components(int $eventId, int $roundId, bool $namesJudges): array
    {
        $breakdown = resolve(ProgressBoard::class)->breakdown($eventId, $roundId);

        if (! $breakdown instanceof JudgeBreakdownData || $breakdown->judges === []) {
            return [Text::make('No judges are assigned to this event yet.')->color('gray')];
        }

        if ($breakdown->entries === []) {
            return [Text::make('This round has no entries yet.')->color('gray')];
        }

        return [
            self::facts($breakdown, $roundId),
            self::matrix($breakdown, $namesJudges, 'matrix_'.$roundId),
            Tabs::make('Judge sheets')->key('judge-sheets-'.$roundId)->tabs(array_map(
                static fn (JudgeColumnData $judge): Tab => self::sheet($breakdown, $judge, $roundId),
                $breakdown->judges,
            )),
        ];
    }

    /**
     * @param  array<string, array{0: int, 1: int}>  $rounds  The event id and round id of each judged segment, keyed by its label
     * @return array<int, Component> One tab per segment with its judge scores
     */
    public static function segmentTabs(array $rounds, bool $namesJudges): array
    {
        if ($rounds === []) {
            return [Text::make('No segment has a judged round yet.')->color('gray')];
        }

        $tabs = [];

        foreach ($rounds as $label => [$eventId, $roundId]) {
            $tabs[] = Tab::make($label)
                ->key('segment-'.$roundId)
                ->icon(Heroicon::OutlinedRectangleStack)
                ->schema(self::components($eventId, $roundId, $namesJudges));
        }

        return [Tabs::make('Segments')->key('judge-segments')->tabs($tabs)];
    }

    private static function facts(JudgeBreakdownData $breakdown, int $roundId): Grid
    {
        $locked = count(array_filter($breakdown->judges, static fn (JudgeColumnData $judge): bool => $judge->isLocked));
        $judges = count($breakdown->judges);

        return Grid::make(['default' => 1, 'sm' => 3])->schema([
            TextEntry::make('judges_locked_'.$roundId)
                ->label('Judges locked')
                ->state($locked.' of '.$judges)
                ->badge()
                ->icon($locked === $judges ? Heroicon::OutlinedLockClosed : Heroicon::OutlinedPencilSquare)
                ->color($locked === $judges ? 'success' : 'warning'),
            TextEntry::make('entries_scored_'.$roundId)
                ->label('Entries')
                ->state((string) count($breakdown->entries))
                ->icon(Heroicon::OutlinedUserGroup)
                ->weight(FontWeight::SemiBold),
            TextEntry::make('criteria_'.$roundId)
                ->label('Criteria')
                ->state(implode(', ', array_map(static fn (CriterionData $criterion): string => $criterion->name.' '.FixedPoint::toText($criterion->weightHundredths, FixedPoint::HUNDREDTHS).'%', $breakdown->criteria)))
                ->placeholder('No criteria yet')
                ->color('gray'),
        ]);
    }

    private static function matrix(JudgeBreakdownData $breakdown, bool $namesJudges, string $name): Section
    {
        $columns = [TableColumn::make('Entry'), TableColumn::make('Candidate')];
        $entries = [
            TextEntry::make('team')->label('Entry')->hiddenLabel()->weight(FontWeight::Bold),
            TextEntry::make('candidate')->label('Candidate')->hiddenLabel()->color('gray')->placeholder('-'),
        ];

        foreach ($breakdown->judges as $judge) {
            $columns[] = TableColumn::make(self::judgeLabel($judge, $namesJudges))->alignment(Alignment::End);
            $entries[] = TextEntry::make('judge_'.$judge->assignmentId)
                ->label($judge->handle)
                ->hiddenLabel()
                ->badge()
                ->alignEnd()
                ->color(static fn (string $state): string => self::cellColor($state));
        }

        $rows = array_map(static function (EntryData $entry) use ($breakdown): array {
            $row = ['team' => $entry->teamCode, 'candidate' => $entry->label ?? $entry->squadName];

            foreach ($breakdown->judges as $judge) {
                $row['judge_'.$judge->assignmentId] = self::cell($breakdown, $judge->assignmentId, $entry->id);
            }

            return $row;
        }, $breakdown->entries);

        return Section::make('Totals by judge')
            ->description('Each judge total out of 100 with the place it gives the entry on that sheet. A missing score is never counted as zero. Under the trimmed mean, the highest and the lowest total of each entry are marked Dropped and do not count.')
            ->icon(Heroicon::OutlinedTableCells)
            ->compact()
            ->schema([
                RepeatableEntry::make($name)
                    ->hiddenLabel()
                    ->extraAttributes(['class' => 'sems-crown-table', 'tabindex' => '0', 'role' => 'region', 'aria-label' => 'Totals by judge, scrolls sideways'])
                    ->state($rows)
                    ->table($columns)
                    ->schema($entries),
            ]);
    }

    private static function sheet(JudgeBreakdownData $breakdown, JudgeColumnData $judge, int $roundId): Tab
    {
        $columns = [TableColumn::make('Entry')];
        $entries = [TextEntry::make('team')->label('Entry')->hiddenLabel()->weight(FontWeight::Bold)];

        foreach ($breakdown->criteria as $criterion) {
            $columns[] = TableColumn::make($criterion->name)->alignment(Alignment::End);
            $entries[] = TextEntry::make('criterion_'.$criterion->id)->label($criterion->name)->hiddenLabel()->alignEnd()->placeholder('-');
        }

        $columns[] = TableColumn::make('Total')->alignment(Alignment::End);
        $columns[] = TableColumn::make('Place')->alignment(Alignment::End);
        $entries[] = TextEntry::make('total')->label('Total')->hiddenLabel()->alignEnd()->weight(FontWeight::Bold)->color(static fn (string $state): ?string => $state === self::MISSING ? 'warning' : null);
        $entries[] = TextEntry::make('place')->label('Place')->hiddenLabel()->alignEnd()->badge()->placeholder('-')->color(static fn (string $state): string => $state === '1st' ? 'success' : 'gray');

        $rows = array_map(static function (EntryData $entry) use ($breakdown, $judge): array {
            $row = ['team' => $entry->teamCode];

            foreach ($breakdown->criteria as $criterion) {
                $value = $breakdown->score($judge->assignmentId, $entry->id, $criterion->id);
                $row['criterion_'.$criterion->id] = $value === null ? null : FixedPoint::toText($value, FixedPoint::THOUSANDTHS);
            }

            $total = $breakdown->total($judge->assignmentId, $entry->id);
            $rank = $breakdown->rank($judge->assignmentId, $entry->id);
            $row['total'] = $total === null ? self::MISSING : FixedPoint::toText($total, FixedPoint::HUNDREDTHS).($breakdown->isDropped($judge->assignmentId, $entry->id) ? ' (dropped)' : '');
            $row['place'] = $rank === null ? null : self::place($rank);

            return $row;
        }, $breakdown->entries);

        return Tab::make($judge->handle)
            ->key('judge-'.$roundId.'-'.$judge->assignmentId)
            ->icon($judge->isLocked ? Heroicon::OutlinedLockClosed : Heroicon::OutlinedPencilSquare)
            ->badge($judge->isLocked ? 'Locked' : null)
            ->badgeColor('success')
            ->schema([
                Text::make($judge->handle.' · '.$judge->statusText)->weight(FontWeight::SemiBold),
                RepeatableEntry::make('sheet_'.$roundId.'_'.$judge->assignmentId)
                    ->hiddenLabel()
                    ->extraAttributes(['class' => 'sems-crown-table', 'tabindex' => '0', 'role' => 'region', 'aria-label' => 'Scores of '.$judge->handle.', scrolls sideways'])
                    ->state($rows)
                    ->table($columns)
                    ->schema($entries),
            ]);
    }

    private static function judgeLabel(JudgeColumnData $judge, bool $namesJudges): string|HtmlString
    {
        return $namesJudges
            ? new HtmlString('<span title="'.e($judge->name).'">'.e($judge->handle).'</span>')
            : $judge->handle;
    }

    /**
     * @return list<string>
     */
    private static function cell(JudgeBreakdownData $breakdown, int $assignmentId, int $entryId): array
    {
        $total = $breakdown->total($assignmentId, $entryId);

        if ($total === null) {
            return [self::MISSING];
        }

        $rank = $breakdown->rank($assignmentId, $entryId);

        $cell = [FixedPoint::toText($total, FixedPoint::HUNDREDTHS), self::place($rank ?? 0)];

        return $breakdown->isDropped($assignmentId, $entryId) ? [...$cell, self::DROPPED] : $cell;
    }

    private static function cellColor(string $state): string
    {
        return match (true) {
            $state === self::MISSING => 'warning',
            $state === self::DROPPED => 'danger',
            $state === '1st' => 'success',
            preg_match('/^\d+(st|nd|rd|th)$/', $state) === 1 => 'info',
            default => 'gray',
        };
    }

    private static function place(int $place): string
    {
        $ordinal = Number::ordinal($place);

        return is_string($ordinal) ? $ordinal : (string) $place;
    }
}
