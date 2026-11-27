<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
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

const pad = (value: number): string => String(value).padStart(2, '0');
const shownPosition = computed(() => pad(props.position));
const shownCount = computed(() => pad(props.count));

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
        <div class="pub-tv-group">
            <button type="button" class="pub-tv-icon" @click="emit('previous')">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M15 18l-6-6 6-6" />
                </svg>
                <span class="sr-only">Previous slide</span>
            </button>
            <button
                type="button"
                class="pub-tv-play"
                :aria-pressed="isPaused"
                @click="emit('toggle')"
            >
                <svg
                    v-if="isPaused"
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path
                        d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"
                    />
                </svg>
                <svg
                    v-else
                    viewBox="0 0 24 24"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <rect x="6" y="5" width="4" height="14" rx="1" />
                    <rect x="14" y="5" width="4" height="14" rx="1" />
                </svg>
                <span>{{ isPaused ? 'Play' : 'Pause' }}</span>
            </button>
            <button type="button" class="pub-tv-icon" @click="emit('next')">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M9 18l6-6-6-6" />
                </svg>
                <span class="sr-only">Next slide</span>
            </button>
        </div>

        <div class="pub-tv-where">
            <p class="pub-tv-count">
                <span class="sr-only">Slide {{ position }} of {{ count }}</span>
                <span aria-hidden="true"
                    ><strong>{{ shownPosition }}</strong>
                    <span class="pub-tv-of">/ {{ shownCount }}</span></span
                >
            </p>
            <ol v-if="count > 1" class="pub-tv-dots" aria-hidden="true">
                <li
                    v-for="dot in count"
                    :key="dot"
                    :data-current="dot === position ? '' : undefined"
                ></li>
            </ol>
        </div>

        <div class="pub-tv-group">
            <button
                type="button"
                class="pub-tv-text"
                :aria-pressed="isFullscreen"
                @click="emit('fullscreen')"
            >
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path
                        v-if="isFullscreen"
                        d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"
                    />
                    <path v-else d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
                </svg>
                <span>{{
                    isFullscreen ? 'Leave full screen' : 'Full screen'
                }}</span>
            </button>
            <button type="button" class="pub-tv-text" @click="emit('exit')">
                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.25"
                    stroke-linecap="round"
                    aria-hidden="true"
                >
                    <path d="M6 6l12 12M18 6L6 18" />
                </svg>
                <span>Exit TV mode</span>
            </button>
        </div>
    </div>
</template>
