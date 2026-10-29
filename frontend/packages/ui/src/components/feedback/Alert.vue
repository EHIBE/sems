<script setup lang="ts">
import { CircleAlert, CircleCheck, Info, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';
import type { Component, HTMLAttributes } from 'vue';
import { cn } from '../../lib/cn';
import { toneSoftClasses } from '../../lib/tone';
import type { Tone } from '../../lib/tone';

type AlertTone = Extract<Tone, 'info' | 'success' | 'warning' | 'danger'>;

interface Props {
    tone?: AlertTone;
    title?: string;
    class?: HTMLAttributes['class'];
}

const props = withDefaults(defineProps<Props>(), {
    tone: 'info',
    title: undefined,
    class: undefined,
});

const icons: Record<AlertTone, Component> = {
    info: Info,
    success: CircleCheck,
    warning: TriangleAlert,
    danger: CircleAlert,
};

const role = computed(() =>
    props.tone === 'warning' || props.tone === 'danger' ? 'alert' : 'status',
);
</script>

<template>
    <div
        :role="role"
        :data-tone="tone"
        :class="
            cn(
                'rounded-control flex items-start gap-3 border border-current/35 p-4 text-base',
                toneSoftClasses[tone],
                props.class,
            )
        "
    >
        <component
            :is="icons[tone]"
            aria-hidden="true"
            class="mt-0.5 size-6 shrink-0"
        />
        <div class="grid min-w-0 flex-1 gap-1 break-words">
            <p
                v-if="title !== undefined"
                class="text-lg leading-snug font-bold"
            >
                {{ title }}
            </p>
            <div><slot /></div>
            <div v-if="$slots.action" class="mt-2 flex flex-wrap gap-2">
                <slot name="action" />
            </div>
        </div>
    </div>
</template>
