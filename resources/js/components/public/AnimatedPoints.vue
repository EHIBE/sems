<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { calm, tween } from './motion';
import { formatPoints } from './snapshot';

const COUNT_MS = 900;

const props = defineProps<{
    value: number;
}>();

const shown = ref(props.value);
let frame = 0;

function stop(): void {
    if (frame !== 0) {
        window.cancelAnimationFrame(frame);
        frame = 0;
    }
}

function run(target: number): void {
    const began = performance.now();

    function step(now: number): void {
        const progress = (now - began) / COUNT_MS;

        if (progress >= 1) {
            shown.value = target;
            frame = 0;

            return;
        }

        shown.value = tween(0, target, progress);
        frame = window.requestAnimationFrame(step);
    }

    shown.value = 0;
    frame = window.requestAnimationFrame(step);
}

onMounted(() => {
    if (!calm() && props.value !== 0) {
        run(props.value);
    }
});

watch(
    () => props.value,
    (next) => {
        stop();
        shown.value = next;
    },
);

onBeforeUnmount(stop);
</script>

<template>
    <span class="pub-points" data-points>{{ formatPoints(shown) }}</span>
</template>
