<script setup lang="ts">
import { computed } from 'vue';
import { chipPaint } from './colors';
import type { ColorTokens } from './types';

const props = defineProps<{
    code: string;
    colors: ColorTokens | null;
}>();

const paint = computed(() => {
    if (props.colors === null) {
        return undefined;
    }

    const colors = chipPaint(
        props.colors.fill,
        props.colors.text,
        props.colors.outline,
    );

    return Object.keys(colors).length === 0 ? undefined : colors;
});
</script>

<template>
    <span
        class="pub-chip inline-flex min-w-12 items-center justify-center rounded-lg px-2 py-0.5 text-sm font-bold tracking-wide"
        :style="paint"
        >{{ code }}</span
    >
</template>
