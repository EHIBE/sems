@php
    $sections = [
        \App\Features\Scoring\Enums\BracketSide::Winners,
        \App\Features\Scoring\Enums\BracketSide::Losers,
        \App\Features\Scoring\Enums\BracketSide::GrandFinal,
    ];
@endphp

<div class="grid grid-cols-1 gap-8">
    @foreach ($sections as $bracket)
        <section @class(['grid grid-cols-1 gap-3', 'border-t border-[var(--sems-lane)] pt-6' => ! $loop->first]) aria-labelledby="bracket-{{ $bracket->value }}">
            <h2 id="bracket-{{ $bracket->value }}" class="flex items-center gap-2 text-base font-semibold text-gray-950 dark:text-white">
                <x-filament::icon :icon="$bracket->getIcon()" class="size-5 text-gray-500 dark:text-gray-400" />
                {{ $bracket->getLabel() }}
            </h2>
            @include('filament.bracket.tree', ['columns' => $this->columns($bracket), 'connectors' => $bracket !== \App\Features\Scoring\Enums\BracketSide::GrandFinal, 'label' => $bracket->getLabel().', scroll sideways for later rounds'])
        </section>
    @endforeach
</div>
