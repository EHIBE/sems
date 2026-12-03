@php
    $view = $this->bracketView();
    $matrix = $this->matrix();
@endphp

<div class="grid grid-cols-1 gap-8">
    <section class="grid grid-cols-1 gap-3" aria-labelledby="bracket-league">
        <h2 id="bracket-league" class="text-base font-semibold text-gray-950 dark:text-white">League table</h2>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="bracket-league">
            <table class="w-full min-w-[36rem] text-sm tabular-nums">
                <thead>
                    <tr class="border-b border-gray-300 text-start text-gray-600 dark:border-gray-700 dark:text-gray-400">
                        <th scope="col" class="px-2 py-2 text-start font-semibold">Rank</th>
                        <th scope="col" class="px-2 py-2 text-start font-semibold">Team</th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold"><abbr title="Played">P</abbr></th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold"><abbr title="Won">W</abbr></th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold"><abbr title="Drawn">D</abbr></th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold"><abbr title="Lost">L</abbr></th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold">For</th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold">Against</th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold">Diff</th>
                        <th scope="col" class="px-2 py-2 text-end font-semibold"><abbr title="League points">Pts</abbr></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--sems-lane)]">
                    @foreach ($view->league as $row)
                        <tr>
                            <td class="px-2 py-2 font-semibold text-gray-950 dark:text-white">{{ $row->rank }}</td>
                            <th scope="row" class="px-2 py-2 text-start font-normal">
                                @include('filament.bracket.team-label', ['entryId' => $row->entryId])
                            </th>
                            <td class="px-2 py-2 text-end">{{ $row->played }}</td>
                            <td class="px-2 py-2 text-end">{{ $row->won }}</td>
                            <td class="px-2 py-2 text-end">{{ $row->drawn }}</td>
                            <td class="px-2 py-2 text-end">{{ $row->lost }}</td>
                            <td class="px-2 py-2 text-end">{{ $this->scoreText($row->scoredThousandths) }}</td>
                            <td class="px-2 py-2 text-end">{{ $this->scoreText($row->concededThousandths) }}</td>
                            <td class="px-2 py-2 text-end">{{ $this->scoreText($row->differenceThousandths(), signed: true) }}</td>
                            <td class="px-2 py-2 text-end font-bold text-gray-950 dark:text-white">{{ $row->points }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-sm text-gray-600 dark:text-gray-400">League points: win 3, draw 1, loss 0. Display only.</p>
    </section>

    <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-matrix">
        <h2 id="bracket-matrix" class="text-base font-semibold text-gray-950 dark:text-white">Head to head</h2>
        <p class="text-sm text-gray-600 dark:text-gray-400">Each row reads as that team against the team in the column.</p>
        <div class="overflow-x-auto" tabindex="0" role="region" aria-labelledby="bracket-matrix">
            <table class="text-sm tabular-nums">
                <thead>
                    <tr class="border-b border-gray-300 dark:border-gray-700">
                        <td class="px-2 py-2"></td>
                        @foreach ($matrix as $row)
                            <th scope="col" class="px-2 py-2 text-center font-bold whitespace-nowrap text-gray-950 dark:text-white">{{ $this->entryOf($row['entryId'])?->teamCode }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--sems-lane)]">
                    @foreach ($matrix as $row)
                        <tr>
                            <th scope="row" class="px-2 py-2 text-start font-normal whitespace-nowrap">
                                @include('filament.bracket.team-label', ['entryId' => $row['entryId']])
                            </th>
                            @foreach ($row['cells'] as $cell)
                                <td
                                    @class([
                                        'min-w-20 px-2 py-2 text-center whitespace-nowrap',
                                        'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-500' => $cell['isSelf'],
                                        'font-semibold text-success-700 dark:text-success-400' => $cell['outcome'] === 'won',
                                        'text-gray-700 dark:text-gray-300' => $cell['outcome'] !== 'won' && ! $cell['isSelf'],
                                    ])
                                >
                                    @if ($cell['isSelf'])
                                        <span aria-hidden="true">-</span><span class="sr-only">Same team</span>
                                    @else
                                        {{ $cell['text'] }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-rounds">
        <h2 id="bracket-rounds" class="text-base font-semibold text-gray-950 dark:text-white">Rounds</h2>
        @include('filament.bracket.tree', ['columns' => $this->columns(\App\Features\Scoring\Enums\BracketSide::Group), 'connectors' => false, 'label' => 'Rounds, scroll sideways for later rounds'])
    </section>

    @php($final = $this->columns(\App\Features\Scoring\Enums\BracketSide::Final))
    @if ($final !== [])
        <section class="grid grid-cols-1 gap-3 border-t border-[var(--sems-lane)] pt-6" aria-labelledby="bracket-final">
            <h2 id="bracket-final" class="text-base font-semibold text-gray-950 dark:text-white">{{ \App\Features\Scoring\Enums\BracketSide::Final->getLabel() }}</h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">League ranks 1 and 2 play the final once every league match is approved. The final decides first and second, and the league table places the rest.</p>
            @include('filament.bracket.tree', ['columns' => $final, 'connectors' => false, 'label' => \App\Features\Scoring\Enums\BracketSide::Final->getLabel()])
        </section>
    @endif
</div>
