<div class="flex items-start gap-3 py-1" role="status">
    <x-filament::icon :icon="$icon" class="mt-0.5 size-5 shrink-0 text-gray-400 dark:text-gray-500" />

    <div class="grid gap-0.5">
        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $heading }}</p>
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $description }}</p>
    </div>
</div>
