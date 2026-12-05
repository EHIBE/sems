@if ($text !== '')
    <div class="sems-maintenance-band" role="status">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedWrenchScrewdriver" class="sems-maintenance-band-icon" />
        <span><span class="sems-maintenance-band-label">Maintenance:</span> {{ $text }}</span>
    </div>
@endif
