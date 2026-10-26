<x-filament-widgets::widget class="fi-wi-fact-line">
    <x-filament::section :heading="$heading" :description="$description" compact>
        <dl class="flex flex-wrap items-center gap-x-6 gap-y-3 text-sm">
            @foreach ($facts as $fact)
                <div class="flex items-center gap-2">
                    <dt class="text-gray-600 dark:text-gray-400">{{ $fact['label'] }}</dt>
                    <dd class="font-semibold tabular-nums text-gray-950 dark:text-white">
                        @if ($fact['color'] !== null)
                            <x-filament::badge :color="$fact['color']" :icon="$fact['icon']">{{ $fact['value'] }}</x-filament::badge>
                        @elseif ($fact['url'] !== null)
                            <a href="{{ $fact['url'] }}" class="underline decoration-gray-400 underline-offset-4 hover:decoration-current focus-visible:outline-2 focus-visible:outline-offset-2">{{ $fact['value'] }}</a>
                        @else
                            {{ $fact['value'] }}
                        @endif
                    </dd>
                </div>
            @endforeach
        </dl>

        @if ($notes !== [])
            <ul class="mt-3 grid gap-1 text-sm text-gray-600 dark:text-gray-400">
                @foreach ($notes as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
