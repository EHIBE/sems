<?php

declare(strict_types=1);

namespace App\Features\Standings\Filament\Tvp\Widgets;

use App\Features\Standings\DTOs\StandingRowData;
use App\Features\Standings\DTOs\StandingsData;
use App\Features\Standings\Filament\Support\CurrentStandings;
use App\Features\Standings\Filament\Tvp\Pages\StandingsPage;
use App\Features\Standings\Support\PointsText;
use App\Shared\Authorization\Role;
use App\Shared\Filament\EditionLabel;
use Filament\Actions\Action;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

final class StandingsPreviewWidget extends TableWidget
{
    private const int LIMIT = 5;

    protected static ?int $sort = 30;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return CurrentStandings::allows(Role::TvpStaff);
    }

    public function table(Table $table): Table
    {
        $rehearsal = resolve(CurrentStandings::class)->isRehearsal();

        return $table
            ->heading(EditionLabel::heading('Top '.self::LIMIT.' departments', $rehearsal))
            ->description(EditionLabel::description('Official standings: approved and locked results only. Refreshes every 30 seconds.', $rehearsal))
            ->records(fn (): array => $this->records())
            ->columns([
                TextColumn::make('rank')
                    ->label('Rank')
                    ->badge()
                    ->icon(fn (mixed $record): ?Heroicon => is_array($record) && ($record['rank'] ?? null) === 1 ? Heroicon::OutlinedTrophy : null)
                    ->color(fn (mixed $record): string => is_array($record) && ($record['rank'] ?? null) === 1 ? 'success' : 'gray'),
                TextColumn::make('code')
                    ->label('Department')
                    ->weight(FontWeight::Bold)
                    ->description(fn (mixed $record): string => is_array($record) && is_string($record['name'] ?? null) ? $record['name'] : ''),
                TextColumn::make('points')
                    ->label('Points')
                    ->weight(FontWeight::Bold)
                    ->icon(Heroicon::OutlinedStar)
                    ->iconColor('gray'),
            ])
            ->headerActions([
                Action::make('openStandings')
                    ->label('Full standings')
                    ->icon(Heroicon::OutlinedTrophy)
                    ->color('gray')
                    ->url(fn (): string => StandingsPage::getUrl())
                    ->visible(fn (): bool => self::canView()),
            ])
            ->paginated(false)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedTrophy)
            ->emptyStateHeading('No official standings yet')
            ->emptyStateDescription('The top departments appear after the first result is approved.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function records(): array
    {
        $standings = resolve(CurrentStandings::class)->official(Role::TvpStaff);

        if (! $standings instanceof StandingsData) {
            return [];
        }

        $records = [];

        foreach (array_slice(array_values($standings->rows), 0, self::LIMIT) as $row) {
            $records[$row->departmentId] = $this->record($row);
        }

        return $records;
    }

    /**
     * @return array<string, mixed>
     */
    private function record(StandingRowData $row): array
    {
        return [
            'rank' => $row->rank,
            'code' => $row->departmentCode,
            'name' => $row->departmentName,
            'points' => PointsText::fromTenths($row->totalPointsTenths),
        ];
    }
}
