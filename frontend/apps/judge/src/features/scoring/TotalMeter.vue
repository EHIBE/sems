<script setup lang="ts">
import { ScoreNumeral } from '@trackbase/ui';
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
        class="border-app-accent-edge bg-app-accent-soft grid gap-2 border-y-4 px-1 py-4"
        aria-live="polite"
        data-testid="weighted-total"
    >
        <h2 class="text-fg text-lg font-bold">{{ heading }}</h2>
        <ScoreNumeral
            :value="text"
            unit="/ 100"
            size="xl"
            data-testid="total-value"
        />
        <div
            role="meter"
            aria-label="Weighted total"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="total.tenths / 10"
            :aria-valuetext="`${text} out of 100`"
            class="bg-surface-raised border-lane h-4 overflow-hidden rounded-sm border-2"
        >
            <div
                class="bg-app-accent h-full"
                :style="{ width: `${percent}%` }"
            />
        </div>
        <p class="text-fg text-base">{{ caption }}</p>
    </section>
</template>
