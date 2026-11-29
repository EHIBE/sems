<div class="sems-bracket-scroll" tabindex="0" role="region" aria-label="{{ $label }}">
    <div class="sems-bracket" @if ($connectors) data-connectors @endif>
        @foreach ($columns as $column)
            <section class="sems-bracket-column" @if ($column['pairs']) data-pairs @endif aria-label="{{ $column['title'] }}">
                <h3 class="text-sm font-semibold whitespace-nowrap text-gray-950 dark:text-white">{{ $column['title'] }}</h3>
                <div class="sems-bracket-slots">
                    @foreach ($column['slots'] as $match)
                        <div class="sems-bracket-slot">
                            @if ($match !== null)
                                @include('filament.bracket.match-card', ['match' => $match])
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
