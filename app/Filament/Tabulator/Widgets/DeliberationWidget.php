<?php

declare(strict_types=1);

namespace App\Filament\Tabulator\Widgets;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Standings\DTOs\DeliberationData;
use App\Features\Standings\Enums\DeliberationStatus;
use App\Filament\Components\Actions\DeliberationActions;
use App\Filament\Components\Queries\DeliberationPanel;
use App\Filament\Tabulator\Pages\ConsolidationPage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

final class DeliberationWidget extends Widget implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected string $view = 'filament.widgets.deliberation';

    protected int|string|array $columnSpan = 'full';

    #[Locked]
    public ?int $editionId = null;

    private DeliberationPanel $panel;

    private ?DeliberationData $loaded = null;

    public static function canView(): bool
    {
        return DeliberationPanel::allows();
    }

    public function boot(DeliberationPanel $panel): void
    {
        $this->panel = $panel;
        $this->loaded = null;
    }

    public function mount(CurrentEdition $currentEdition): void
    {
        $this->editionId = $currentEdition->resolve()?->id;
    }

    public function status(Schema $schema): Schema
    {
        if ($this->editionId === null) {
            return $schema->components([
                Callout::make('Final deliberation')
                    ->description('There is no active or selected edition.')
                    ->icon(Heroicon::OutlinedMinusCircle)
                    ->color('gray'),
            ]);
        }

        $editionId = $this->editionId;

        return $schema->components([
            Callout::make(fn (): string => 'Final deliberation: '.$this->deliberation()->status->getLabel())
                ->key('deliberation')
                ->description(fn (): string => $this->description($this->deliberation()))
                ->icon(fn (): BackedEnum => $this->deliberation()->status->getIcon())
                ->color(fn (): string => $this->deliberation()->status->getColor())
                ->actions([
                    DeliberationActions::start(fn (): int => $editionId, $this->forget(...)),
                    DeliberationActions::finalize(fn (): int => $editionId, $this->forget(...)),
                    Action::make('openBoard')
                        ->label('Open the consolidation board')
                        ->icon(Heroicon::OutlinedTableCells)
                        ->color('gray')
                        ->url(ConsolidationPage::getUrl())
                        ->visible(fn (): bool => $this->deliberation()->status !== DeliberationStatus::NotStarted),
                ]),
        ]);
    }

    private function deliberation(): DeliberationData
    {
        return $this->loaded ??= $this->panel->of((int) $this->editionId);
    }

    private function forget(): void
    {
        $this->loaded = null;
    }

    private function description(DeliberationData $deliberation): string
    {
        $summary = $this->panel->summary($deliberation);

        if ($deliberation->status !== DeliberationStatus::NotStarted || $this->editionId === null) {
            return $summary;
        }

        $blocker = $this->panel->startBlocker($this->editionId);

        return $blocker === null ? $summary : $summary.' Not yet possible: '.$blocker;
    }
}
