<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from 'vue';
import { calm, tween } from './motion';

const COUNT_MS = 1100;

const props = withDefaults(
    defineProps<{
        value: number;
        delay?: number | null;
        decimals?: number;
    }>(),
    { delay: null, decimals: 1 },
);

function rounded(value: number): number {
    const factor = 10 ** props.decimals;

    return Math.round(value * factor) / factor;
}

const shown = ref(props.value);
let frame = 0;
let starter: ReturnType<typeof setTimeout> | null = null;

function stop(): void {
    if (frame !== 0) {
        window.cancelAnimationFrame(frame);
        frame = 0;
    }

    if (starter !== null) {
        clearTimeout(starter);
        starter = null;
    }
}

function countUp(delay: number): void {
    stop();

    if (calm() || typeof window.requestAnimationFrame !== 'function') {
        shown.value = props.value;

        return;
    }

    shown.value = 0;
    starter = setTimeout(() => {
        starter = null;
        const started = performance.now();
        const step = (time: number): void => {
            const progress = (time - started) / COUNT_MS;

            shown.value =
                progress >= 1
                    ? props.value
                    : rounded(tween(0, props.value, progress));
            frame = progress >= 1 ? 0 : window.requestAnimationFrame(step);
        };

        frame = window.requestAnimationFrame(step);
    }, delay);
}

watch(
    () => props.delay,
    (delay) => {
        if (delay !== null) {
            countUp(delay);
        }
    },
);

watch(
    () => props.value,
    (value) => {
        stop();
        shown.value = value;
    },
);

onBeforeUnmount(stop);
</script>

<template>
    <span class="pub-points" data-points>{{ shown.toFixed(decimals) }}</span>
</template>
