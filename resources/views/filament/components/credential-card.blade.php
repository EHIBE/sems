<div class="grid gap-4">
    @foreach ($cards as $card)
        @if ($card['value'] === null)
            <p class="text-sm font-medium text-danger-600 dark:text-danger-400">{{ $expired }}</p>
        @else
            <section
                class="grid gap-2 rounded-xl border border-gray-200 p-4 dark:border-white/10"
                x-data="{ left: {{ $card['seconds'] }} }"
                x-init="let tick = setInterval(() => { left = Math.max(0, left - 1); if (left === 0) { clearInterval(tick) } }, 1000)"
            >
                <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $card['heading'] }}</h3>

                @foreach ($card['lines'] as $line)
                    <p class="text-sm text-gray-700 dark:text-gray-300">{{ $line }}</p>
                @endforeach

                <div x-show="left > 0" class="flex items-center gap-3">
                    <span x-ref="value" class="font-mono text-2xl font-extrabold tracking-wider text-gray-950 dark:text-white">{{ $card['value'] }}</span>
                    <x-filament::icon-button
                        icon="heroicon-o-clipboard-document"
                        color="gray"
                        label="Copy"
                        tooltip="Copy"
                        x-on:click="window.navigator.clipboard.writeText($refs.value.textContent.trim())"
                    />
                </div>

                <p x-show="left > 0" class="text-sm text-gray-600 dark:text-gray-400">
                    Expires at {{ $card['expires'] }} ({{ $zone }}), in
                    <span class="tabular-nums" x-text="Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0')"></span>.
                    It can be reopened until then.
                </p>

                <p x-show="left === 0" x-cloak class="text-sm font-medium text-danger-600 dark:text-danger-400">{{ $expired }}</p>
            </section>
        @endif
    @endforeach
</div>
