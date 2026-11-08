<?php

declare(strict_types=1);

namespace App\Filament\Admin\Pages;

use App\Features\Health\Actions\RetryFailedJobAction;
use App\Features\Health\DTOs\FailedJobData;
use App\Features\Health\Models\Queries\FailedJobList;
use App\Features\Health\Support\DisplayTime;
use App\Filament\Components\Concerns\HealthPageAccess;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\DetailedProblemNotification;
use App\Filament\Components\Panel\PanelNavigationGroup;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use UnitEnum;

final class FailedJobsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::System;

    protected static ?string $navigationLabel = 'Failed jobs';

    protected static ?string $title = 'Failed jobs';

    protected static ?string $slug = 'failed-jobs';

    protected static ?int $navigationSort = 20;

    private FailedJobList $jobs;

    private DisplayTime $display;

    public static function canAccess(): bool
    {
        return HealthPageAccess::allows('view');
    }

    public function boot(FailedJobList $jobs, DisplayTime $display): void
    {
        $this->jobs = $jobs;
        $this->display = $display;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (int|string $page, int|string $recordsPerPage): LengthAwarePaginator => $this->paginated((int) $page, (int) $recordsPerPage))
            ->columns([
                TextColumn::make('name')
                    ->label('Job')
                    ->weight(FontWeight::Bold)
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->iconColor('danger')
                    ->description(static fn (mixed $record): string => is_array($record) && is_string($record['summary'] ?? null) ? $record['summary'] : '')
                    ->wrap(),
                TextColumn::make('queue')
                    ->label('Queue')
                    ->badge()
                    ->color('gray')
                    ->icon(Heroicon::OutlinedQueueList),
                TextColumn::make('failed_at')
                    ->label('Failed at')
                    ->icon(Heroicon::OutlinedClock)
                    ->tooltip('Shown in Asia/Manila time'),
                TextColumn::make('id')
                    ->label('ID')
                    ->prefix('#')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('failed_at', 'desc')
            ->recordActions([$this->retryAction()])
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->poll('30s')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('No failed jobs')
            ->emptyStateDescription('A job that fails on the queue appears here, and can be put back on the queue.');
    }

    public function getSubheading(): string
    {
        return 'Jobs the queue worker gave up on, newest first. A retry puts the job back on the queue and is audited.';
    }

    private function retryAction(): Action
    {
        return Action::make('retry')
            ->label('Retry')
            ->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalHeading('Retry this failed job')
            ->modalDescription('The job goes back on the queue and leaves this list. The retry is recorded in the audit log.')
            ->visible(static fn (): bool => HealthPageAccess::allows('retryJob'))
            ->action(function (mixed $record, RetryFailedJobAction $retry): void {
                try {
                    $retry->execute(PanelActor::current(), $this->idOf($record));
                } catch (ProblemException $problemException) {
                    DetailedProblemNotification::make($problemException)->send();

                    return;
                }

                $this->flushCachedTableRecords();

                Notification::make()->success()->title('Job put back on the queue')->send();
            });
    }

    /**
     * @return LengthAwarePaginator<int, array<string, mixed>>
     */
    private function paginated(int $page, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, min(FailedJobList::MAX_PER_PAGE, $perPage));
        $page = max(1, $page);
        $result = $this->jobs->page($page, $perPage);
        $records = [];

        foreach ($result->jobs as $job) {
            $records[$job->id] = $this->record($job);
        }

        return new LengthAwarePaginator($records, $result->total, $perPage, $page);
    }

    /**
     * @return array<string, mixed>
     */
    private function record(FailedJobData $job): array
    {
        return [
            'id' => $job->id,
            'name' => $job->name,
            'queue' => $job->queue,
            'failed_at' => $this->display->format($job->failedAt),
            'summary' => $job->summary,
        ];
    }

    private function idOf(mixed $record): int
    {
        $id = is_array($record) ? ($record['id'] ?? null) : null;

        return is_int($id) ? $id : 0;
    }
}
