<script setup lang="ts">
import { computed } from 'vue';
import { formatTotal, type WeightedTotal } from './weighted';

const props = defineProps<{ total: WeightedTotal; heading: string }>();

const text = computed(() => formatTotal(props.total));
const percent = computed(() => Math.min(100, props.total.tenths / 10));
const caption = computed(() =>
    props.total.complete
        ? 'All criteria scored'
        : `${props.total.scored} of ${props.total.of} criteria scored`,
);
</script>

<template>
    <section
        class="rounded-card border-border-subtle bg-surface grid gap-2 border p-4"
        aria-live="polite"
        data-testid="weighted-total"
    >
        <h2 class="text-fg-muted text-base font-semibold">{{ heading }}</h2>
        <p class="text-3xl font-bold tabular-nums">
            <span data-testid="total-value">{{ text }}</span>
            <span class="text-fg-muted text-xl font-semibold"> / 100</span>
        </p>
        <div
            role="meter"
            aria-label="Weighted total"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="total.tenths / 10"
            :aria-valuetext="`${text} out of 100`"
            class="bg-sunken h-3 overflow-hidden rounded-full"
        >
            <div
                class="bg-primary h-full rounded-full"
                :style="{ width: `${percent}%` }"
            />
        </div>
        <p class="text-fg-muted text-sm">{{ caption }}</p>
    </section>
</template>
