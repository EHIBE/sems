@php
    $sides = [1 => $match->first, 2 => $match->second];
    $schedule = $this->scheduleOf($match->roundId);
    $canPick = $this->canPick($match);
    $cardActions = array_filter(
        [($this->editMatchAction)(['round' => $match->roundId]), ($this->reviewResultAction)(['round' => $match->roundId])],
        static fn (\Filament\Actions\Action $action): bool => $action->isVisible(),
    );
@endphp

<article
    class="sems-match grid gap-2 rounded-[var(--sems-radius-card)] border border-gray-300 bg-white p-3 text-sm dark:border-gray-700 dark:bg-gray-900"
    aria-labelledby="match-{{ $match->roundId }}-name"
    data-match-state="{{ $match->state->value }}"
    wire:key="match-{{ $match->roundId }}"
>
    <header class="flex flex-wrap items-start justify-between gap-2">
        <div class="grid min-w-0 gap-0.5">
            <p class="text-xs font-semibold text-gray-600 tabular-nums dark:text-gray-400" data-match-number>Game {{ $match->number }}</p>
            <h4 id="match-{{ $match->roundId }}-name" class="font-semibold text-gray-950 dark:text-white">{{ $match->name }}</h4>
            @if ($match->isConditional)
                <p class="text-xs text-gray-600 dark:text-gray-400">{{ $match->state === \App\Features\Scoring\Enums\MatchState::NotNeeded ? 'Not needed' : 'If needed' }}</p>
            @endif
        </div>
        <x-filament::badge :color="$match->state->getColor()" :icon="$match->state->getIcon()">{{ $match->state->getLabel() }}</x-filament::badge>
    </header>

    <ul class="grid divide-y divide-[var(--sems-lane)] border-y border-[var(--sems-lane)]">
        @foreach ($sides as $number => $side)
            @php
                $entry = $this->entryOf($side->entryId);
                $swatch = $this->swatchOf($side->entryId);
                $isPickable = $canPick && $entry !== null;
                $swapAction = ($this->swapTeamAction)(['round' => $match->roundId, 'side' => $number]);
            @endphp

            <li class="flex items-center gap-2" data-side="{{ $number }}" @if ($side->isWinner) data-winner @endif>
                @if ($isPickable)
                    <button
                        type="button"
                        wire:click="pick({{ $match->roundId }}, {{ $number }})"
                        aria-pressed="{{ $side->isWinner ? 'true' : 'false' }}"
                        class="sems-match-pick flex min-h-11 min-w-0 flex-1 items-center gap-2 rounded-[var(--sems-radius-control)] px-2 py-1.5 text-start hover:bg-gray-950/5 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-white/5"
                    >
                        <span class="sr-only">Advance </span>
                        @include('filament.bracket.match-side')
                    </button>
                @else
                    <div class="flex min-h-11 min-w-0 flex-1 items-center gap-2 px-2 py-1.5">
                        @include('filament.bracket.match-side')
                    </div>
                @endif

                @if ($swapAction->isVisible())
                    {{ $swapAction }}
                @endif
            </li>
        @endforeach
    </ul>

    @if ($schedule['time'] !== null || $schedule['venue'] !== null)
        <p class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-gray-600 tabular-nums dark:text-gray-400">
            @if ($schedule['time'] !== null)
                <time datetime="{{ $schedule['datetime'] }}">{{ $schedule['time'] }}</time>
            @endif
            @if ($schedule['venue'] !== null)
                <span>{{ $schedule['venue'] }}</span>
            @endif
        </p>
    @endif

    @if ($cardActions !== [])
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            @foreach ($cardActions as $cardAction)
                {{ $cardAction }}
            @endforeach
        </div>
    @endif
</article>
