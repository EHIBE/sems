<script setup lang="ts">
defineProps<{
    position: number;
    count: number;
    isPaused: boolean;
    isFullscreen: boolean;
}>();

const emit = defineEmits<{
    previous: [];
    toggle: [];
    next: [];
    fullscreen: [];
    exit: [];
    hold: [held: boolean];
}>();

function release(event: FocusEvent): void {
    const container = event.currentTarget;

    emit(
        'hold',
        container instanceof HTMLElement &&
            event.relatedTarget instanceof Node &&
            container.contains(event.relatedTarget),
    );
}
</script>

<template>
    <div
        class="pub-tv-controls"
        role="group"
        aria-label="Slideshow controls"
        @focusin="emit('hold', true)"
        @focusout="release"
    >
        <button type="button" class="pub-button" @click="emit('previous')">
            Previous
        </button>
        <button
            type="button"
            class="pub-button"
            :aria-pressed="isPaused"
            @click="emit('toggle')"
        >
            {{ isPaused ? 'Play' : 'Pause' }}
        </button>
        <button type="button" class="pub-button" @click="emit('next')">
            Next
        </button>
        <p class="pub-tv-count">Slide {{ position }} of {{ count }}</p>
        <button
            type="button"
            class="pub-button"
            :aria-pressed="isFullscreen"
            @click="emit('fullscreen')"
        >
            {{ isFullscreen ? 'Leave full screen' : 'Full screen' }}
        </button>
        <button
            type="button"
            class="pub-button pub-tv-exit"
            @click="emit('exit')"
        >
            Exit TV mode
        </button>
    </div>
</template>
