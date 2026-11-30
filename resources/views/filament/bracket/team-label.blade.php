@php
    $entry = $this->entryOf($entryId);
    $swatch = $this->swatchOf($entryId);
@endphp

<span class="flex min-w-0 items-center gap-2">
    @if ($swatch !== null)
        <span aria-hidden="true" class="size-3 shrink-0 rounded-full border border-gray-500" style="background-color: {{ $swatch }}"></span>
    @endif
    <span class="font-bold text-gray-950 tabular-nums dark:text-white">{{ $entry?->teamCode ?? '-' }}</span>
    @if ($entry !== null)
        <span class="truncate text-gray-700 dark:text-gray-300">{{ $entry->squadName }}</span>
    @endif
</span>
