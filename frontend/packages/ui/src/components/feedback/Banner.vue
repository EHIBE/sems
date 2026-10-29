<script setup lang="ts">
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { toneSoftClasses } from '../../lib/tone';
import type { Tone } from '../../lib/tone';
import { bannerPresets } from './banner';
import type { BannerKind } from './banner';

interface Props {
    kind?: BannerKind;
    tone?: Tone;
    icon?: Component;
    message?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    kind: undefined,
    tone: undefined,
    icon: undefined,
    message: undefined,
    class: undefined,
});

const preset = computed(() =>
    props.kind === undefined ? null : bannerPresets[props.kind],
);
const resolvedTone = computed<Tone>(
    () => props.tone ?? preset.value?.tone ?? 'info',
);
const resolvedIcon = computed(() => props.icon ?? preset.value?.icon);
const resolvedMessage = computed(() => props.message ?? preset.value?.message);
</script>

<template>
    <div
        role="status"
        :data-kind="kind"
        :class="
            cn(
                'min-h-tap flex border-b border-current/40 text-base font-medium',
                toneSoftClasses[resolvedTone],
                kind === 'rehearsal' &&
                    'bg-[repeating-linear-gradient(135deg,var(--color-accent-bg)_0_10px,var(--color-warning-bg)_10px_20px)]',
                props.class,
            )
        "
    >
        <div
            class="mx-auto flex w-full max-w-3xl min-w-0 flex-wrap items-center gap-x-3 gap-y-1 px-4 py-2 md:px-6"
        >
            <component
                :is="resolvedIcon"
                v-if="resolvedIcon !== undefined"
                aria-hidden="true"
                class="size-5 shrink-0"
            />
            <p class="min-w-0 flex-[1_1_12rem] break-words">
                <slot>{{ resolvedMessage }}</slot>
            </p>
            <div
                v-if="$slots.action"
                class="flex max-w-full flex-wrap items-center gap-2"
            >
                <slot name="action" />
            </div>
        </div>
    </div>
</template>
