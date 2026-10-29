<ol class="flex items-center gap-1.5 text-xs whitespace-nowrap" aria-label="Result path" data-result-path="{{ $current }}">
    @foreach (\App\Features\Submissions\Enums\ResultPathStep::checkpoints() as $number => $label)
        @php
            $status = $number < $current ? 'done' : ($number === $current ? 'active' : 'next');
        @endphp

        <li class="flex items-center gap-1.5" data-step-status="{{ $status }}" @if ($status === 'active') aria-current="step" @endif>
            @if ($number > 1)
                <span aria-hidden="true" class="h-px w-2.5 {{ $status === 'next' ? 'bg-gray-300 dark:bg-gray-600' : 'bg-[var(--sems-done)]' }}"></span>
            @endif

            <span
                aria-hidden="true"
                @class([
                    'grid size-5 shrink-0 place-items-center rounded-full text-xs leading-none font-semibold tabular-nums',
                    'bg-[var(--sems-done)] text-[var(--sems-done-ink)]' => $status === 'done',
                    'bg-[var(--sems-lead)] text-[var(--sems-lead-ink)] ring-1 ring-[var(--sems-lead-ring)]' => $status === 'active',
                    'border border-gray-500 text-gray-700 dark:border-gray-400 dark:text-gray-300' => $status === 'next',
                ])
            >{{ $number }}</span>

            <span
                @class([
                    'text-gray-950 dark:text-white' => $status === 'done',
                    'font-semibold text-gray-950 dark:text-white' => $status === 'active',
                    'text-gray-600 dark:text-gray-400' => $status === 'next',
                ])
            >{{ $label }}<span class="sr-only">{{ $status === 'done' ? ', done' : ($status === 'active' ? ', current step' : ', not yet') }}</span></span>
        </li>
    @endforeach
</ol>
