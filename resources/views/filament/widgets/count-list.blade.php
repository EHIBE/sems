<x-filament-widgets::widget class="fi-wi-count-list">
    <x-filament::section :heading="$heading" :description="$description" compact>
        <dl class="divide-y divide-gray-950/5 text-sm dark:divide-white/10">
            @foreach ($rows as $row)
                <div class="flex min-h-11 items-center justify-between gap-4 py-2">
                    <dt class="text-gray-700 dark:text-gray-300">
                        @if ($row['url'] !== null)
                            <a href="{{ $row['url'] }}" class="underline decoration-gray-400 underline-offset-4 hover:decoration-current focus-visible:outline-2 focus-visible:outline-offset-2">{{ $row['label'] }}</a>
                        @else
                            {{ $row['label'] }}
                        @endif
                    </dt>
                    <dd class="font-semibold tabular-nums text-gray-950 dark:text-white">{{ $row['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($note !== null)
            <p class="mt-2 flex items-center gap-2 text-sm {{ $noteTone === 'warning' ? 'text-warning-700 dark:text-warning-400' : 'text-gray-600 dark:text-gray-400' }}">
                <x-filament::icon :icon="$noteIcon" class="size-4 shrink-0" />
                <span>{{ $note }}</span>
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
