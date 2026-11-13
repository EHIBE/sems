<script setup lang="ts">
import { ScoreNumeral } from '@sems/ui';
import { computed, useId } from 'vue';
import { formatMaximum, formatTotal, type WeightedTotal } from './weighted';

const props = defineProps<{ total: WeightedTotal; heading: string }>();

const headingId = `total-${useId()}`;
const text = computed(() => formatTotal(props.total));
const maximum = computed(() => formatMaximum(props.total));
const percent = computed(() =>
    props.total.maxTenths <= 0
        ? 0
        : Math.min(100, (props.total.tenths / props.total.maxTenths) * 100),
);
const caption = computed(() =>
    props.total.complete
        ? 'All criteria scored'
        : `${props.total.scored} of ${props.total.of} criteria scored`,
);
</script>

<template>
    <section
        class="border-border bg-surface rounded-card grid gap-3 border p-4"
        :aria-labelledby="headingId"
        data-testid="weighted-total"
    >
        <div class="flex flex-wrap items-baseline justify-between gap-x-4">
            <h2 :id="headingId" class="text-fg text-xl font-bold">
                {{ heading }}
            </h2>
            <ScoreNumeral
                :value="text"
                :unit="`/ ${maximum}`"
                size="xl"
                :tone="total.complete ? 'default' : 'muted'"
                aria-hidden="true"
                data-testid="total-value"
            />
        </div>
        <div
            role="meter"
            aria-label="Your total"
            aria-valuemin="0"
            :aria-valuemax="total.maxTenths / 10"
            :aria-valuenow="total.tenths / 10"
            :aria-valuetext="`${text} out of ${maximum}`"
            class="bg-sunken border-lane h-3 overflow-hidden rounded-sm border"
        >
            <div class="bg-lead h-full" :style="{ width: `${percent}%` }" />
        </div>
        <p
            class="sr-only"
            aria-live="polite"
            aria-atomic="true"
            data-testid="total-live"
        >
            {{ heading }} {{ text }} out of {{ maximum }}
        </p>
        <div
            class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2"
        >
            <p class="text-fg text-base">{{ caption }}</p>
            <slot />
        </div>
    </section>
</template>
