<?php

declare(strict_types=1);

namespace App\Features\Editions\Filament\Support\Widgets;

use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Enums\EditionKind;
use App\Features\Editions\Models\Edition;
use App\Shared\Authorization\Actor;
use App\Shared\Filament\EditionLabel;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Gate;

abstract class EditionOverviewWidget extends Widget
{
    protected static ?int $sort = 70;

    protected string $view = 'filament.widgets.fact-line';

    protected int|string|array $columnSpan = 'full';

    private ?EditionData $edition = null;

    private bool $resolved = false;

    private CurrentEdition $editions;

    public static function canView(): bool
    {
        return self::allowed();
    }

    public function boot(CurrentEdition $editions): void
    {
        $this->editions = $editions;
        $this->resolved = false;
    }

    protected function editionUrl(): ?string
    {
        return null;
    }

    /**
     * @return array{heading: string, description: string, facts: list<array{label: string, value: string, url: ?string, color: ?string, icon: string|BackedEnum|null}>, notes: list<string>}
     */
    protected function getViewData(): array
    {
        $edition = $this->currentEdition();
        $rehearsalExists = self::allowed() && $this->rehearsalExists();

        return [
            'heading' => EditionLabel::heading('Current edition', $edition?->isRehearsal() === true),
            'description' => 'The edition this panel is working on.',
            'facts' => self::allowed() ? $this->facts($edition, $rehearsalExists) : [],
            'notes' => self::allowed() ? $this->notes($edition, $rehearsalExists) : [],
        ];
    }

    /**
     * @return list<array{label: string, value: string, url: ?string, color: ?string, icon: string|BackedEnum|null}>
     */
    private function facts(?EditionData $edition, bool $rehearsalExists): array
    {
        $rehearsal = $this->fact('Rehearsal edition', $rehearsalExists ? 'Exists' : 'None');

        if (! $edition instanceof EditionData) {
            return [$this->fact('Current edition', 'None', $this->editionUrl()), $rehearsal];
        }

        return [
            $this->fact('Edition', $edition->name, $this->editionUrl()),
            $this->fact('Year', (string) $edition->year),
            $this->fact('Status', $edition->status->getLabel(), color: $edition->status->getColor(), icon: $edition->status->getIcon()),
            $this->fact('Type', $edition->kind->getLabel(), color: $edition->kind->getColor(), icon: $edition->kind->getIcon()),
            $this->fact('Dates', $edition->startsOn->format('d M').' to '.$edition->endsOn->format('d M Y')),
            $this->fact('Release delay', $edition->releaseDelayMinutes.' min'),
            $rehearsal,
        ];
    }

    /**
     * @return list<string>
     */
    private function notes(?EditionData $edition, bool $rehearsalExists): array
    {
        $notes = [];

        if (! $edition instanceof EditionData) {
            $notes[] = 'Create and activate an edition first.';
        }

        if (! $rehearsalExists) {
            $notes[] = 'No rehearsal edition yet. Create one to train with fake data.';
        }

        return $notes;
    }

    /**
     * @return array{label: string, value: string, url: ?string, color: ?string, icon: string|BackedEnum|null}
     */
    private function fact(string $label, string $value, ?string $url = null, ?string $color = null, string|BackedEnum|null $icon = null): array
    {
        return ['label' => $label, 'value' => $value, 'url' => $url, 'color' => $color, 'icon' => $icon];
    }

    private function rehearsalExists(): bool
    {
        return array_any($this->editions->all(), fn (EditionData $edition): bool => $edition->kind === EditionKind::Rehearsal);
    }

    private function currentEdition(): ?EditionData
    {
        if (! $this->resolved) {
            $this->edition = self::allowed() ? $this->editions->resolve() : null;
            $this->resolved = true;
        }

        return $this->edition;
    }

    private static function allowed(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor) {
            return false;
        }

        return Gate::forUser($user)->allows('viewAny', Edition::class);
    }
}
