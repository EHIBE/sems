<?php

declare(strict_types=1);

namespace App\Features\Health\Filament\Jpg\Pages;

use App\Features\Health\Actions\RefreshReverbCheckAction;
use App\Features\Health\DTOs\HealthCardData;
use App\Features\Health\Enums\HealthStatus;
use App\Features\Health\Filament\Support\HealthPageAccess;
use App\Features\Health\Filament\Support\PanelActor;
use App\Features\Health\Filament\Support\ProblemNotification;
use App\Features\Health\Models\Queries\HealthReport;
use App\Shared\Core\Problems\ProblemException;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

final class HealthPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Health';

    protected static ?string $title = 'System health';

    protected static ?string $slug = 'health';

    protected static ?int $navigationSort = 10;

    private HealthReport $report;

    public static function canAccess(): bool
    {
        return HealthPageAccess::allows('view');
    }

    public function boot(HealthReport $report): void
    {
        $this->report = $report;
    }

    public function mount(): void
    {
        abort_unless(self::canAccess(), 403);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2, 'xl' => 3])
                ->key('cards')
                ->poll('30s')
                ->schema(fn (): array => array_map($this->section(...), $this->report->cards())),
        ]);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh and check Reverb')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function (RefreshReverbCheckAction $refresh): void {
                    $this->checkReverb($refresh);
                }),
            Action::make('systemSettings')
                ->label('Thresholds and flags')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => route('filament.jpg.pages.system-settings')),
        ];
    }

    private function checkReverb(RefreshReverbCheckAction $refresh): void
    {
        try {
            $reading = $refresh->execute(PanelActor::current());
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();

            return;
        }

        $notification = Notification::make()->title($reading->isReachable ? 'Reverb is reachable' : 'Reverb is not reachable');

        ($reading->isReachable ? $notification->success() : $notification->danger())->send();
    }

    private function section(HealthCardData $card): Section
    {
        return Section::make($card->name)
            ->description($card->detail)
            ->schema([
                Text::make($card->value)->size(TextSize::Large)->weight(FontWeight::Bold),
                Text::make($card->status->label())->badge()->color($this->color($card->status)),
            ]);
    }

    private function color(HealthStatus $status): string
    {
        return match ($status) {
            HealthStatus::Ok => 'success',
            HealthStatus::Warning => 'warning',
            HealthStatus::Critical => 'danger',
        };
    }
}
