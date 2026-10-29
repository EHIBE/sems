<script setup lang="ts">
import { ChevronLeft } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';

interface Props {
    title: string;
    subtitle?: string;
    level?: 1 | 2;
    backLabel?: string;
    backHref?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    subtitle: undefined,
    level: 2,
    backLabel: undefined,
    backHref: undefined,
    class: undefined,
});

const emit = defineEmits<{ back: [] }>();

const backClasses =
    'min-h-tap min-w-tap text-app-accent-text hover:bg-sunken rounded-control -ml-2 inline-flex shrink-0 cursor-pointer items-center justify-center gap-1 px-2 font-semibold transition-colors duration-120';
</script>

<template>
    <div
        data-page-header
        :class="
            cn(
                'border-lane flex flex-wrap items-start gap-x-3 gap-y-2 border-b pb-3',
                props.class,
            )
        "
    >
        <template v-if="backLabel !== undefined">
            <a
                v-if="backHref !== undefined"
                :href="backHref"
                :class="backClasses"
                @click="emit('back')"
            >
                <ChevronLeft aria-hidden="true" class="size-6" />
                <span>{{ backLabel }}</span>
            </a>
            <button
                v-else
                type="button"
                :class="backClasses"
                @click="emit('back')"
            >
                <ChevronLeft aria-hidden="true" class="size-6" />
                <span>{{ backLabel }}</span>
            </button>
        </template>
        <div class="grid min-w-0 flex-[1_1_12rem] gap-1">
            <component
                :is="level === 1 ? 'h1' : 'h2'"
                class="text-fg text-2xl leading-tight font-extrabold tracking-tight break-words"
            >
                {{ title }}
            </component>
            <p v-if="subtitle !== undefined" class="text-fg-muted text-base">
                {{ subtitle }}
            </p>
        </div>
        <div
            v-if="$slots.actions"
            class="flex shrink-0 items-center gap-2 max-sm:ml-auto"
        >
            <slot name="actions" />
        </div>
    </div>
</template>
