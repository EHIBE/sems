<span class="grid min-w-0 flex-1 gap-0.5">
    <span class="text-xs text-gray-600 dark:text-gray-400" data-side-label>{{ $number === 1 ? $this->event()->side_labels->first() : $this->event()->side_labels->second() }}</span>
    @if ($entry !== null)
        <span class="flex min-w-0 items-center gap-2">
            @if ($swatch !== null)
                <span aria-hidden="true" class="size-3 shrink-0 rounded-full border border-gray-500" style="background-color: {{ $swatch }}"></span>
            @endif
            <span @class(['font-bold tabular-nums', 'text-gray-600 dark:text-gray-400' => $match->loserEntryId === $entry->id, 'text-gray-950 dark:text-white' => $match->loserEntryId !== $entry->id])>{{ $entry->teamCode }}</span>
            <span class="truncate text-gray-700 dark:text-gray-300">{{ $entry->squadName }}</span>
        </span>
    @else
        <span class="text-gray-600 italic dark:text-gray-400">{{ $side->placeholder ?? 'To be decided' }}</span>
    @endif

    @if ($side->hasBye)
        <span class="text-xs text-gray-600 dark:text-gray-400">Bye</span>
    @endif
</span>

@if ($side->isWinner)
    <span class="flex shrink-0 items-center gap-1 text-xs font-semibold text-success-700 dark:text-success-400">
        <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckCircle" class="size-4" />
        Won
    </span>
@endif

@if ($side->scoreThousandths !== null)
    <span @class(['shrink-0 tabular-nums', 'font-bold text-gray-950 dark:text-white' => $side->isWinner, 'text-gray-700 dark:text-gray-300' => ! $side->isWinner])>{{ $this->scoreText($side->scoreThousandths) }}</span>
@endif
