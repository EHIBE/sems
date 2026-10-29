<x-filament-widgets::widget class="fi-wi-reading-rows">
    <div @if (filled($pollingInterval)) wire:poll.{{ $pollingInterval }} @endif>
        <x-filament::section :heading="$heading" :description="$description">
            <ul class="-mx-3 divide-y divide-[var(--sems-lane)]">
                @foreach ($rows as $row)
                    <li {{ (new \Illuminate\View\ComponentAttributeBag($row['attributes']))->merge(['data-tone' => $row['tone'] ?? 'none']) }}>
                        @if ($row['url'] !== null)
                            <a
                                href="{{ $row['url'] }}"
                                @if ($row['newTab'] ?? false) target="_blank" rel="noopener" @endif
                                @class([
                                    'flex min-h-12 items-center gap-3 rounded-[var(--sems-radius-control)] px-3 py-2.5 hover:bg-gray-950/5 focus-visible:outline-2 focus-visible:outline-offset-2 dark:hover:bg-white/5',
                                    'bg-danger-50 dark:bg-danger-500/15' => $row['loud'],
                                ])
                            >
                                @include('filament.widgets.reading-row-body', ['row' => $row])
                            </a>
                        @else
                            <div
                                @class([
                                    'flex min-h-12 items-center gap-3 rounded-[var(--sems-radius-control)] px-3 py-2.5',
                                    'bg-danger-50 dark:bg-danger-500/15' => $row['loud'],
                                ])
                            >
                                @include('filament.widgets.reading-row-body', ['row' => $row])
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
