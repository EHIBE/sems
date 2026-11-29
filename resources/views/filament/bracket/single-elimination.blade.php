@php
    $thirdPlace = $this->columns(\App\Features\Scoring\Enums\BracketSide::ThirdPlace);
@endphp

<div class="grid grid-cols-1 gap-8">
    <section class="grid grid-cols-1 gap-3" aria-labelledby="bracket-winners">
        <h2 id="bracket-winners" class="text-base font-semibold text-gray-950 dark:text-white">Bracket</h2>
        @include('filament.bracket.tree', ['columns' => $this->columns(\App\Features\Scoring\Enums\BracketSide::Winners), 'connectors' => true, 'label' => 'Bracket, scroll sideways for later rounds'])
    </section>

    @if ($thirdPlace !== [])
        <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-third">
            <h2 id="bracket-third" class="text-base font-semibold text-gray-950 dark:text-white">{{ \App\Features\Scoring\Enums\BracketSide::ThirdPlace->getLabel() }}</h2>
            @include('filament.bracket.tree', ['columns' => $thirdPlace, 'connectors' => false, 'label' => \App\Features\Scoring\Enums\BracketSide::ThirdPlace->getLabel()])
        </section>
    @endif
</div>
