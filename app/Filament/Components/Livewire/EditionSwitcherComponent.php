<?php

declare(strict_types=1);

namespace App\Filament\Components\Livewire;

use App\Features\Editions\Actions\SelectEditionAction;
use App\Features\Editions\Contracts\CurrentEdition;
use App\Features\Editions\DTOs\EditionData;
use App\Features\Editions\Models\Edition;
use App\Filament\Components\Concerns\PanelActor;
use App\Filament\Components\Notification\ProblemNotification;
use App\Shared\Authorization\Actor;
use App\Shared\Core\Problems\ProblemException;
use App\Shared\Settings\SettingKey;
use App\Shared\Settings\SettingsReader;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Access\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

abstract class EditionSwitcherComponent extends Component
{
    public string $selected = '';

    private CurrentEdition $currentEdition;

    private SettingsReader $settings;

    private SelectEditionAction $selectEdition;

    private Gate $gate;

    public function boot(
        CurrentEdition $currentEdition,
        SettingsReader $settings,
        SelectEditionAction $selectEdition,
        Gate $gate,
    ): void {
        $this->currentEdition = $currentEdition;
        $this->settings = $settings;
        $this->selectEdition = $selectEdition;
        $this->gate = $gate;
    }

    public function mount(): void
    {
        $resolved = $this->currentEdition->resolve();
        $default = $this->currentEdition->activeReal();

        $this->selected = $resolved instanceof EditionData && $resolved->id !== $default?->id ? (string) $resolved->id : '';
    }

    public function updatedSelected(string $value): void
    {
        if ($value !== '' && ! ctype_digit($value)) {
            $this->mount();

            return;
        }

        $editionId = $value === '' ? null : (int) $value;

        try {
            $this->selectEdition->execute(PanelActor::current(), $editionId);
        } catch (ProblemException $problemException) {
            ProblemNotification::make($problemException)->send();
            $this->mount();

            return;
        }

        $this->dispatch('edition-switched');
    }

    #[Computed]
    public function isVisible(): bool
    {
        $user = Filament::auth()->user();

        if (! $user instanceof Actor || ! $this->gate->forUser($user)->allows('select', Edition::class)) {
            return false;
        }

        if (! $this->settings->boolean(SettingKey::FlagRehearsalVisible)) {
            return false;
        }

        return array_any($this->currentEdition->all(), fn (EditionData $edition): bool => $edition->isRehearsal());
    }

    /**
     * @return array<int|string, string>
     */
    #[Computed]
    public function options(): array
    {
        $default = $this->currentEdition->activeReal();
        $options = ['' => $default instanceof EditionData ? 'Active edition: '.$default->name : 'No active edition'];

        $editions = $this->currentEdition->all();
        $nameCounts = array_count_values(array_map(static fn (EditionData $edition): string => $edition->name, $editions));

        foreach ($editions as $edition) {
            $options[(string) $edition->id] = $nameCounts[$edition->name] > 1
                ? $edition->name.' ('.$edition->kind->value.', '.$edition->status->value.')'
                : $edition->name;
        }

        return $options;
    }

    public function render(): string
    {
        return <<<'BLADE'
            <div x-on:edition-switched.window="window.location.reload()">
                @if ($this->isVisible)
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="selected" aria-label="Edition">
                            @foreach ($this->options as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                @endif
            </div>
            BLADE;
    }
}
