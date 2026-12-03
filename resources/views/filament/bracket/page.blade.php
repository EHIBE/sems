@php
    $view = $this->bracketView();
    $format = $this->competitionFormat();
    $updated = $this->updatedAt();
    $placings = $this->placings();
@endphp

<x-filament-panels::page>
    <div class="grid min-w-0 grid-cols-1 gap-6" @unless ($isWhatIfMode || $isPreview) wire:poll.10s.visible @endunless data-bracket-format="{{ $format->value }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-filament::badge :color="$format->getColor()" :icon="$format->getIcon()">{{ $format->getLabel() }}</x-filament::badge>
            <p class="text-sm text-gray-600 tabular-nums dark:text-gray-400">
                @if ($isWhatIfMode || $isPreview)
                    Live updates paused
                @else
                    Updated <time datetime="{{ $updated['datetime'] }}">{{ $updated['time'] }}</time>, Manila time
                @endif
            </p>
        </div>

        @if ($isPreview)
            <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedEye" heading="Preview, not saved" description="This is the bracket the current seeding would build. Nothing changes until you build the bracket." role="status" />
        @elseif ($isWhatIfMode)
            <x-filament::callout color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedSparkles" heading="What if, not saved" description="Pick the winner of a match that is next to play to see where each team goes. Only you see this, and nothing is saved." role="status" />
        @endif

        @if ($view->matches === [])
            <x-filament::empty-state :icon="\Filament\Support\Icons\Heroicon::OutlinedTrophy" heading="No bracket yet" description="The organizer builds the bracket from the seeding." />
        @else
            @switch ($format)
                @case (\App\Features\Events\Enums\CompetitionFormat::DoubleElimination)
                    @include('filament.bracket.double-elimination')
                    @break
                @case (\App\Features\Events\Enums\CompetitionFormat::RoundRobinFinal)
                @case (\App\Features\Events\Enums\CompetitionFormat::RoundRobin)
                    @include('filament.bracket.round-robin')
                    @break
                @default
                    @include('filament.bracket.single-elimination')
            @endswitch

            @if ($placings !== [])
                <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-placings">
                    <h2 id="bracket-placings" class="text-base font-semibold text-gray-950 dark:text-white">Placings from the bracket</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">These places become the final ranking that {{ \App\Shared\Settings\BrandingLabel::tabulator() }} approves.</p>
                    <ol class="grid divide-y divide-[var(--sems-lane)] border-y border-[var(--sems-lane)]">
                        @foreach ($placings as $placing)
                            <li class="flex min-h-11 items-center gap-3 px-2 py-2">
                                <span class="sems-bib-plate h-8 min-w-10 px-2 text-sm font-extrabold text-[var(--sems-bib-ink)] tabular-nums">{{ $placing['place'] }}</span>
                                @include('filament.bracket.team-label', ['entryId' => $placing['entryId']])
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($view->teams !== [])
                <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-teams">
                    <h2 id="bracket-teams" class="text-base font-semibold text-gray-950 dark:text-white">Teams</h2>
                    <ul class="grid border-t border-[var(--sems-lane)] md:grid-cols-2 md:gap-x-6">
                        @foreach ($view->teams as $team)
                            <li class="flex min-h-12 flex-wrap items-center gap-x-3 gap-y-1 border-b border-[var(--sems-lane)] px-2 py-2">
                                <span class="min-w-0 flex-1">
                                    @include('filament.bracket.team-label', ['entryId' => $team->entryId])
                                </span>
                                <x-filament::badge :color="$team->standing->getColor()" :icon="$team->standing->getIcon()">{{ $team->standing->getLabel() }}</x-filament::badge>
                                <span class="text-sm text-gray-700 tabular-nums dark:text-gray-300">{{ $team->wins }} {{ $team->wins === 1 ? 'win' : 'wins' }}, {{ $team->losses }} {{ $team->losses === 1 ? 'loss' : 'losses' }}</span>
                                @if ($team->nextMatch !== null)
                                    <span class="basis-full text-sm text-gray-600 dark:text-gray-400">Next: {{ $team->nextMatch }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif
    </div>
</x-filament-panels::page>
