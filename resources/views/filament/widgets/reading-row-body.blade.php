@php
    $tone = $row['tone'];
    $toneText = match ($tone) {
        'danger' => 'text-danger-700 dark:text-danger-400',
        'warning' => 'text-warning-700 dark:text-warning-400',
        'success' => 'text-success-700 dark:text-success-400',
        'info' => 'text-info-700 dark:text-info-400',
        default => 'text-gray-600 dark:text-gray-400',
    };
@endphp

<x-filament::icon :icon="$row['icon']" class="size-5 shrink-0 {{ $tone !== null ? $toneText : 'text-gray-400 dark:text-gray-500' }}" />

<span class="min-w-0 flex-1">
    <span class="block text-sm font-medium text-gray-950 dark:text-white">{{ $row['label'] }}</span>
    @if (filled($row['detail']))
        <span @class(['block whitespace-pre-line text-sm text-pretty', $toneText])>{{ $row['detail'] }}</span>
    @endif
</span>

<span
    @class([
        'shrink-0 text-right text-base font-semibold tabular-nums',
        'text-danger-700 dark:text-danger-400' => $tone === 'danger',
        'text-warning-700 dark:text-warning-400' => $tone === 'warning',
        'text-gray-950 dark:text-white' => ! in_array($tone, ['danger', 'warning'], true),
    ])
>{{ $row['value'] }}</span>
