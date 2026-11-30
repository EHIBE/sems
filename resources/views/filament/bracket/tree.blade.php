<div class="sems-bracket-scroll" tabindex="0" role="region" aria-label="{{ $label }}">
    <div class="sems-bracket" @if ($connectors) data-connectors @endif>
        @foreach ($columns as $column)
            <section class="sems-bracket-column" @if ($column['pairs']) data-pairs @endif aria-label="{{ $column['title'] }}">
                <h3 @class(['text-sm font-semibold whitespace-nowrap text-gray-950 dark:text-white', 'sr-only' => $column['title'] === $label])>{{ $column['title'] }}</h3>
                <div class="sems-bracket-slots">
                    @foreach ($column['slots'] as $slot)
                        <div class="sems-bracket-slot" @if ($slot['joinsIn']) data-joins-in @endif @if ($slot['joinsOut']) data-joins-out @endif>
                            @if ($slot['match'] !== null)
                                @include('filament.bracket.match-card', ['match' => $slot['match']])
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</div>
